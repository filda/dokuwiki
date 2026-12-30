<?php

namespace dokuwiki\HTTP;

/**
 * Utilities to send HTTP Headers
 */
class Headers
{
    /**
     * Send a Content-Security-Polica Header
     *
     * Expects an associative array with individual policies and their values
     *
     * @param array $policy
     * @param Response|null $response the current response when not given
     */
    public static function contentSecurityPolicy($policy, ?Response $response = null)
    {
        foreach ($policy as $key => $values) {
            // if the value is not an array, we also accept newline terminated strings
            if (!is_array($values)) $values = explode("\n", $values);
            $values = array_map(trim(...), $values);
            $values = array_unique($values);
            $values = array_filter($values);
            $policy[$key] = $values;
        }

        $cspheader = 'Content-Security-Policy:';
        foreach ($policy as $key => $values) {
            if ($values) {
                $cspheader .= " $key " . implode(' ', $values) . ';';
            } else {
                $cspheader .= " $key;";
            }
        }

        ($response ?? Response::fromRequest())->header($cspheader);
    }
}
