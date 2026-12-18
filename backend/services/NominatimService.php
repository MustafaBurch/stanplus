<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../utils/exceptions.php';
require_once __DIR__ . '/../utils/Logger.php';

// Finds the coordinates of an address with OpenStreetMap Nominatim (the external API).
// The rules for an external call: always a timeout, check the status and the JSON,
// write the real reason to the error log, and give the client a friendly 503.
// Every call is written to info.log, every failure to error.log.
class NominatimService
{
    private const UNAVAILABLE = "The map service is not available right now. Please try again later.";
    private $base_url;
    private $timeout;
    private $user_agent;
    private $place;   // the address of the current call, e.g. "Zagrebačka 12, Sarajevo"

    // null = the value from config.php (a test passes an address where nothing answers)
    public function __construct($base_url = null, $timeout = null, $user_agent = null)
    {
        $this->base_url = $base_url ?? Config::NOMINATIM_URL();
        $this->timeout = $timeout ?? Config::NOMINATIM_TIMEOUT();
        $this->user_agent = $user_agent ?? Config::NOMINATIM_USER_AGENT();
    }

    // Returns only what the frontend needs:
    // ["latitude" => 43.8532, "longitude" => 18.3985, "display_name" => "Zagrebačka 12, Sarajevo, ..."]
    public function geocode($address, $city_name)
    {
        $this->place = "\"$address, $city_name\"";   // for the log lines
        $start = microtime(true);
        $url = $this->base_url . "/search?" . http_build_query([
            "q" => "$address, $city_name, Bosnia and Herzegovina",
            "format" => "jsonv2",
            "limit" => 1,
            "countrycodes" => "ba",
        ]);

        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,                // seconds to connect
            CURLOPT_TIMEOUT => (int) $this->timeout,    // seconds for the whole request
            CURLOPT_HTTPHEADER => ["User-Agent: " . $this->user_agent, "Accept: application/json"],
        ]);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        if ($body === false) {
            $this->fail("no answer (" . curl_error($curl) . ")");   // timeout, DNS, no internet
        }
        if ($status !== 200) {
            $this->fail("HTTP status $status");
        }
        $results = json_decode($body, true);
        if (!is_array($results)) {
            $this->fail("the answer is not JSON");
        }
        if ($results === []) {
            Logger::info("Nominatim: {$this->place} -> no result");
            throw new NotFoundException("No location was found for this address.");
        }
        if (!isset($results[0]["lat"], $results[0]["lon"])) {
            $this->fail("unexpected JSON");
        }

        $ms = round((microtime(true) - $start) * 1000);
        Logger::info("Nominatim: {$this->place} -> {$results[0]['lat']}, {$results[0]['lon']} ({$ms}ms)");
        return [
            "latitude" => (float) $results[0]["lat"],
            "longitude" => (float) $results[0]["lon"],
            "display_name" => $results[0]["display_name"] ?? "",
        ];
    }

    // The real reason goes to the error log; the client only gets the friendly message (503)
    private function fail($reason)
    {
        Logger::error("Nominatim: $reason for {$this->place}");
        throw new ExternalServiceException(self::UNAVAILABLE);
    }
}
