<?php

namespace EMailChef\Service;

class ApiService
{
    const ENDPOINT = 'https://app.emailchef.com';

    /**
     * @param string $method get|post|put|delete
     * @param string $path
     * @param string|array|null $data JSON-encoded payload (ignored for GET)
     * @param string|null $consumerKey
     * @param string|null $consumerSecret
     * @return array{body: mixed, code: int|string, debug: mixed}
     * @throws \Exception on connection failure
     */
    public function call($method, $path, $data = null, $consumerKey = null, $consumerSecret = null)
    {

        $endpoint_url = apply_filters('emailchef_endpoint_url', self::ENDPOINT);
        $endpoint_path = $endpoint_url . $path;

        $headers = array(
            'Content-Type' => 'application/json',
        );

        if (!is_null($consumerKey) && !is_null($consumerSecret)) {
            $headers['consumerKey'] = $consumerKey;
            $headers['consumerSecret'] = $consumerSecret;
        }

        $args = array(
            'method' => strtoupper($method),
            'headers' => $headers,
            'timeout' => 30,
        );

        if ('get' !== $method && !is_null($data) && $data !== array()) {
            $args['body'] = is_string($data) ? $data : json_encode($data);
        }

        $response = wp_remote_request($endpoint_path, $args);

        if (is_wp_error($response)) {
            throw new \Exception($response->get_error_message());
        }

        $raw_body = wp_remote_retrieve_body($response);
        $body = json_decode($raw_body);
        if (is_null($body) && trim($raw_body) !== '' && strtolower(trim($raw_body)) !== 'null') {
            // Not JSON: hand back the raw body as-is.
            $body = $raw_body;
        }

        return array('body' => $body, 'code' => wp_remote_retrieve_response_code($response), 'debug' => $response);
    }
}
