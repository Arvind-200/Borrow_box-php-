<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BorrowRequest;
use App\Core\Service;
use DateTimeImmutable;
use PDO;
use PDOException;
use Exception;

class BorrowRequestService extends Service
{
    public function createRequest(
        PDO $pdo,
        int $borrowerId,
        int $productId,
        string $startDate,
        string $endDate,
        ?string $message = null
    ): BorrowRequest {
        $product = $this->findProduct($pdo, $productId);
        if (!$product) {
            throw new Exception('Product not found', 404);
        }

        $ownerId = (int) $product['user_id'];
        if ($ownerId === $borrowerId) {
            throw new Exception('You cannot borrow your own product', 409);
        }
        if ((string) ($product['is_published'] ?? '0') !== '1') {
            throw new Exception('Product is not published', 409);
        }
        if ((string) ($product['moderation_status'] ?? '') !== 'active') {
            throw new Exception('Product is not active', 409);
        }
        if ((string) ($product['availability'] ?? '') !== 'Available') {
            throw new Exception('Product is not available', 409);
        }

        $start = $this->parseDate($startDate, 'Start');
        $end = $this->parseDate($endDate, 'End');
        if ($end < $start) {
            throw new Exception('End date cannot be before the start date', 422);
        }

        $message = $message !== null ? trim($message) : null;
        if ($message === '') {
            $message = null;
        }
        $messageLength = function_exists('mb_strlen') ? mb_strlen($message ?? '') : strlen($message ?? '');
        if ($message !== null && $messageLength > 500) {
            throw new Exception('Message must be 500 characters or fewer', 422);
        }

        $existing = BorrowRequest::findByProductAndBorrower($pdo, $productId, $borrowerId);
        if ($existing && $existing->status === 'Pending') {
            throw new Exception('You already have a pending request for this product', 409);
        }

        $accepted = BorrowRequest::findAcceptedByProduct($pdo, $productId);
        if ($accepted) {
            throw new Exception('This product already has an accepted request', 409);
        }

        $request = new BorrowRequest([
            'product_id' => $productId,
            'owner_id' => $ownerId,
            'borrower_id' => $borrowerId,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'message' => $message,
            'status' => 'Pending',
        ]);

        try {
            $request->save($pdo);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw new Exception('A pending request already exists for this product', 409);
            }
            throw $exception;
        }

        return $request;
    }

    public function acceptRequest(PDO $pdo, int $requestId, int $ownerId): BorrowRequest
    {
        return $this->transition($pdo, $requestId, static function (BorrowRequest $request, array $product) use ($pdo, $ownerId): void {
            if ($request->owner_id !== $ownerId) {
                throw new Exception('Only the product owner can accept requests', 403);
            }
            if ($request->status !== 'Pending') {
                throw new Exception('Only pending requests can be accepted', 409);
            }
            if ((string) ($product['availability'] ?? '') !== 'Available') {
                throw new Exception('Product is not available', 409);
            }

            $pdo->prepare("UPDATE products SET availability = 'Not Available' WHERE id = ?")
                ->execute([$request->product_id]);

            $request->status = 'Accepted';
            $request->decided_at = date('Y-m-d H:i:s');
            $request->decided_by = $ownerId;
            $request->save($pdo);
        });
    }

    public function rejectRequest(PDO $pdo, int $requestId, int $ownerId): BorrowRequest
    {
        return $this->transition($pdo, $requestId, static function (BorrowRequest $request) use ($ownerId): void {
            if ($request->owner_id !== $ownerId) {
                throw new Exception('Only the product owner can reject requests', 403);
            }
            if ($request->status !== 'Pending') {
                throw new Exception('Only pending requests can be rejected', 409);
            }

            $request->status = 'Rejected';
            $request->decided_at = date('Y-m-d H:i:s');
            $request->decided_by = $ownerId;
            $request->save($pdo);
        });
    }

    public function cancelRequest(PDO $pdo, int $requestId, int $borrowerId): BorrowRequest
    {
        return $this->transition($pdo, $requestId, static function (BorrowRequest $request) use ($pdo, $borrowerId): void {
            if ($request->borrower_id !== $borrowerId) {
                throw new Exception('Only the borrower can cancel this request', 403);
            }
            if (!in_array($request->status, ['Pending', 'Accepted'], true)) {
                throw new Exception('Only pending or accepted requests can be cancelled', 409);
            }

            if ($request->status === 'Accepted') {
                $pdo->prepare("UPDATE products SET availability = 'Available' WHERE id = ?")
                    ->execute([$request->product_id]);
            }

            $request->status = 'Cancelled';
            $request->cancelled_at = date('Y-m-d H:i:s');
            $request->cancelled_by = $borrowerId;
            $request->save($pdo);
        });
    }

    public function completeRequest(PDO $pdo, int $requestId, int $ownerId): BorrowRequest
    {
        return $this->transition($pdo, $requestId, static function (BorrowRequest $request) use ($pdo, $ownerId): void {
            if ($request->owner_id !== $ownerId) {
                throw new Exception('Only the product owner can complete this request', 403);
            }
            if ($request->status !== 'Accepted') {
                throw new Exception('Only accepted requests can be completed', 409);
            }

            $pdo->prepare("UPDATE products SET availability = 'Available' WHERE id = ?")
                ->execute([$request->product_id]);

            $request->status = 'Completed';
            $request->completed_at = date('Y-m-d H:i:s');
            $request->completed_by = $ownerId;
            $request->save($pdo);
        });
    }

    public function getMyRequests(PDO $pdo, int $borrowerId, ?string $status = null): array
    {
        return BorrowRequest::findByBorrower($pdo, $borrowerId, $status);
    }

    public function getIncomingRequests(PDO $pdo, int $ownerId, ?string $status = null): array
    {
        return BorrowRequest::findByOwner($pdo, $ownerId, $status);
    }

    public function getRequest(PDO $pdo, int $requestId): ?BorrowRequest
    {
        return BorrowRequest::findById($pdo, $requestId);
    }

    private function transition(PDO $pdo, int $requestId, callable $mutator): BorrowRequest
    {
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('SELECT * FROM borrow_requests WHERE id = ? FOR UPDATE');
            $stmt->execute([$requestId]);
            $row = $stmt->fetch();

            if (!$row) {
                throw new Exception('Request not found', 404);
            }

            $request = new BorrowRequest($row);

            $productStmt = $pdo->prepare('SELECT * FROM products WHERE id = ? FOR UPDATE');
            $productStmt->execute([$request->product_id]);
            $product = $productStmt->fetch();

            if (!$product) {
                throw new Exception('Product not found', 404);
            }

            $mutator($request, $product);

            $pdo->commit();
        } catch (Exception $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        return $request;
    }

    private function parseDate(string $value, string $label): DateTimeImmutable
    {
        $value = trim($value);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new Exception($label . ' date must be a valid calendar date', 422);
        }

        return $date;
    }

    private function findProduct(PDO $pdo, int $productId): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT id, user_id, product_name, category, product_condition, rent_per_day,
                    description, availability, location, image, is_published, moderation_status, created_at
             FROM products
             WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$productId]);

        $row = $stmt->fetch();
        return $row ?: null;
    }
}
