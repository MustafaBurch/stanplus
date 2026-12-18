<?php
require_once __DIR__ . '/../utils/Logger.php';

// Request logging: one info.log line for every request, written right after the answer was sent.
// index.php registers log() for Flight's "flight.response.sent" event, which Flight fires after
// every answer: a normal one, an error (400–500), a 404 for an unknown URL or a 405.
//   [2026-12-18 14:05:12] INFO GET /apartments 200 user=- role=guest 35ms
class RequestLogMiddleware
{
    public function log($response)
    {
        // REQUEST_TIME_FLOAT: when PHP received the request (seconds, with microseconds)
        $ms = round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000);
        Logger::info(Logger::request_summary($response->status()) . " {$ms}ms");
    }
}
