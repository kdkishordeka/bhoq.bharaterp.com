<?php
class Language {

    public static function getName($key) {
        Session::init();
        $access = Session::getArr(Session::LANGUAGE)[$key];
        return $access;
    }

    const sign_in = "sign_in";
    const sign_in_to_your_account = "sign_in_to_your_account";
    const email_or_phone = "email_or_phone";
    const password = "password";
    const remember_me = "remember_me";
    const forgot_password = "forgot_password";
    const form_validation_email_or_phone_required = "form_validation_email_or_phone_required";
    const form_validation_password_required = "form_validation_password_required";
    const please_wait = "please_wait";
    const signed_in_successfully_redirecting = "signed_in_successfully_redirecting";
    const invalid_credentials = "invalid_credentials";
    const failed_to_process_server_response = "failed_to_process_server_response";
    const an_error_occurred_during_sign_in = "an_error_occurred_during_sign_in";
    const server_error = "server_error";
    const success = "success";
    const form_validation = "form_validation";
    const copyright = "copyright";
    const login_with_your_phone_number = "login_with_your_phone_number";
    const verification_code_sent_to_whatsapp = "verification_code_sent_to_whatsapp";
    const phone_no = "phone_no";
    const new_on_platform = "new_on_platform";
    const create_an_account = "create_an_account";
}
?>
