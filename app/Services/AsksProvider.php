<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;

/** Shared by the clients that read figures. */
trait AsksProvider
{
    /** Tries again when the other side is busy, not when it says no. */
    private function send(\Closure $request): Response
    {
        try {
            return retry(3, function () use ($request) {
                $response = $request();

                return $response->serverError() || $response->status() === 429 ? $response->throw() : $response;
            }, fn (int $attempt) => $attempt * 2000, fn (\Throwable $e) => $e instanceof RequestException || $e instanceof ConnectionException);
        } catch (RequestException $e) {
            return $e->response;
        } catch (ConnectionException) {
            // Its message holds the address asked, so it is not passed on.
            throw new SourceException(class_basename(self::class).' could not be reached. It is tried again at the next sync.');
        }
    }

    /** Long lists are cut to the best rows of each day. */
    private function best(array $rows, array $by, int $perDay = 500): array
    {
        return collect($rows)->groupBy('date')->flatMap(fn ($day) => $day->sortBy(array_map(fn ($key) => [$key, 'desc'], $by))->take($perDay))->values()->all();
    }
}
