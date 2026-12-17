<?php

/**
 * Adds backward-compatible diagnostic fields to RMS JSON responses.
 */
class RmsResponse {

    public static function normalize($response, $endpoint = "") {
        $response = is_array($response) ? $response : array();
        $response["SUCCESS"] = isset($response["SUCCESS"]) ? $response["SUCCESS"] : 0;

        if (isset($response["MESSAGE"]) && !isset($response["MASSAGE"])) {
            $response["MASSAGE"] = $response["MESSAGE"];
        }
        if (isset($response["MASSAGE"]) && !isset($response["MESSAGE"])) {
            $response["MESSAGE"] = $response["MASSAGE"];
        }
        if (!isset($response["MESSAGE"])) {
            $response["MESSAGE"] = intval($response["SUCCESS"]) > 0 ? "TXN_SUCCESS" : "TXN_FAILED";
            $response["MASSAGE"] = $response["MESSAGE"];
        }
        if (!isset($response["ERROR_CODE"])) {
            $response["ERROR_CODE"] = intval($response["SUCCESS"]) > 0 ? "" : strval($response["MESSAGE"]);
        }

        $context = RmsRequestContext::ensure($endpoint);
        $response["TRACE_ID"] = isset($response["TRACE_ID"]) && trim(strval($response["TRACE_ID"])) !== ""
                ? $response["TRACE_ID"]
                : $context["trace_id"];
        $response["OPERATION_UUID"] = isset($response["OPERATION_UUID"]) && trim(strval($response["OPERATION_UUID"])) !== ""
                ? $response["OPERATION_UUID"]
                : $context["operation_uuid"];

        return $response;
    }

    public static function failure($code, $message = "", $extra = array()) {
        $code = trim(strval($code));
        $message = trim(strval($message)) !== "" ? trim(strval($message)) : $code;
        return self::normalize(array_merge(array(
                    "SUCCESS" => 0,
                    "MESSAGE" => $message,
                    "MASSAGE" => $message,
                    "ERROR_CODE" => $code,
                    "RS" => array()
                        ), is_array($extra) ? $extra : array()));
    }
}

