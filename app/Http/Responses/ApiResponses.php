<?php

namespace App\Http\Responses;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

trait ApiResponses
{
    protected function ok(mixed $data = null, string $message = 'OK', array $meta = [], int $code = 200)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => (object) $meta,
        ], $code);
    }

    protected function created(mixed $data, string $message = 'Created')
    {
        return $this->ok($data, $message, [], 201);
    }

    protected function fail(string $message = 'Error', int $code = 400, array $errors = [])
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $code);
    }

    protected function paginated(LengthAwarePaginator $paginator, string $message = 'OK')
    {
        return $this->ok(
            $paginator->items(),
            $message,
            [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]
        );
    }
}


