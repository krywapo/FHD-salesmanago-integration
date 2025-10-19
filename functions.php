<?php

/**
 * Salesmanago integration
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class FH_Dom_Salesmanago_Integration_Complete {

    const SALESMANAGO_API_URL = 'https://www.salesmanago.com/api/contact/upsert';

    public function __construct() {
        add_action( 'elementor_pro/forms/actions/salesmanago', [ $this, 'handle_salesmanago_action' ], 10, 2 );
    }

    public function handle_salesmanago_action( $record, $handler ) {
        $form_name = $record->get_form_settings( 'form_name' );
        
        $fields_from_post = $_POST['form_fields'] ?? []; 

        $client_id = 'x';
        $api_secret = 'x'; 
        $owner_email = 'x';
        $api_key_request_value = 'x'; 
        $fixed_sha = 'x'; 

        if ( empty( $client_id ) || empty( $api_secret ) || empty( $owner_email ) || empty( $api_key_request_value ) ) {
            error_log( 'FHD Salesmanago Integration Error (Complete): Salesmanago API settings are not fully configured.' );
            $handler->add_response_data( 'salesmanago_error', 'Integracja Salesmanago nie została poprawnie skonfigurowana. Skontaktuj się z administratorem.' );
            return;
        }

        switch ( $form_name ) {
            case 'Kalkulator':
                $data_to_send = $this->prepare_calculator_data( $fields_from_post, $client_id, $api_secret, $owner_email, $api_key_request_value, $fixed_sha );
                break;
            case 'Wniosek o rente dozywotnia': 
                $data_to_send = $this->prepare_annuity_application_data( $fields_from_post, $client_id, $api_secret, $owner_email, $api_key_request_value, $fixed_sha );
                break;
            default:
                error_log( 'FHD Salesmanago Integration Error (Complete): Unknown form name - ' . $form_name . '.' );
                $handler->add_response_data( 'salesmanago_error', 'Wystąpił błąd w konfiguracji formularza. Skontaktuj się z administratorem.' );
                return;
        }

        if ( ! empty( $data_to_send ) ) {
            $this->send_to_salesmanago( $data_to_send );
        }
    }

    private function prepare_calculator_data( $fields, $client_id, $api_secret_for_sha, $owner_email, $api_key_for_request, $fixed_sha ) {
        $contact = [
            'email' => '', 'name' => '', 'lastName' => '', 'phone' => '', 'address' => [],
        ];

        $email_val = $fields['field_a18f6b3'] ?? '';
        if ( ! empty( $email_val ) ) {
            $contact['email'] = sanitize_email( $email_val );
        } else {
            error_log( 'FHD Salesmanago Integration Error (Complete): Email (field_a18f6b3) is missing for Kalkulator.' ); return [];
        }

        $full_name_val = $fields['field_c901fbe'] ?? '';
        if ( ! empty( $full_name_val ) ) {
            $full_name = sanitize_text_field( $full_name_val );
            $name_parts = explode( ' ', $full_name, 2 ); $contact['name'] = $name_parts[0] ?? ''; $contact['lastName'] = $name_parts[1] ?? '';
        }
        
        $phone_val = $fields['field_25fc363'] ?? '';
        if ( ! empty( $phone_val ) ) $contact['phone'] = sanitize_text_field( $phone_val );
        
        $city_val = $fields['field_8980797'] ?? '';
        if ( ! empty( $city_val ) ) $contact['address'] = [ 'city' => sanitize_text_field( $city_val ) ];

        $properties = [];
        $plec_val = $fields['name'] ?? '';
        if ( ! empty( $plec_val ) ) $properties['plec'] = sanitize_text_field( $plec_val );
        
        $wiek_val = $fields['field_f8e343f'] ?? '';
        if ( ! empty( $wiek_val ) ) $properties['wiek'] = (int) sanitize_text_field( $wiek_val );
        
        $nieruchomosc_val = $fields['field_050d4ae'] ?? ''; 
        if ( ! empty( $nieruchomosc_val ) ) $properties['nieruchomosc'] = sanitize_text_field( $nieruchomosc_val );
        
        $metraz_val = $fields['field_9af13a2'] ?? ''; 
        if ( ! empty( $metraz_val ) ) $properties['metraz'] = (int) sanitize_text_field( $metraz_val );

        $custom_properties = [];
        $dob_val = $fields['data_urodzenia'] ?? ''; 
        if ( ! empty($dob_val) ) {
            $date_value = strtotime( sanitize_text_field( $dob_val ) );
            if ( $date_value ) $custom_properties[] = [ 'name' => 'data_urodzenia', 'type' => 'DATE', 'value' => date( 'Ymd', $date_value ) ];
        }

        $consent_details = [];
        $current_millis = round( microtime( true ) * 1000 ); 

        if ( ! empty( $fields['field_9a2c473'] ) ) $consent_details[] = [ 'consentName' => 'ZGODA_OBSLUGA_ZAPYTANIA', 'consentAccept' => true, 'agreementDate' => $current_millis, 'optOut' => false, 'consentDescriptionId' => 5141 ];
        if ( ! empty( $fields['field_ffa47d0'] ) ) $consent_details[] = [ 'consentName' => 'ZGODA_URZADZENIA', 'consentAccept' => true, 'agreementDate' => $current_millis, 'optOut' => false, 'consentDescriptionId' => 5142 ];
        if ( ! empty( $fields['klauzulainfo'] ) ) $consent_details[] = [ 'consentName' => 'ZGODA_KLAUZULA', 'consentAccept' => true, 'agreementDate' => $current_millis, 'optOut' => false, 'consentDescriptionId' => 5143 ];

        return $this->build_salesmanago_request_body( $client_id, $api_secret_for_sha, $owner_email, $api_key_for_request, $fixed_sha, $contact, $properties, $custom_properties, $consent_details, 'WWW_KALKULATOR' );
    }

    private function prepare_annuity_application_data( $fields, $client_id, $api_secret_for_sha, $owner_email, $api_key_for_request, $fixed_sha ) {
        $contact = [
            'email' => '', 'name' => '', 'lastName' => '', 'phone' => '', 'address' => [],
        ];

        $email_val = $fields['field_a18f6b3'] ?? '';
        if ( ! empty( $email_val ) ) {
            $contact['email'] = sanitize_email( $email_val );
        } else {
            error_log( 'FHD Salesmanago Integration Error (Complete): Email is missing for Wniosek o rentę dożywotnią.' ); return [];
        }

        $name_val = $fields['name'] ?? '';
        if ( ! empty( $name_val ) ) $contact['name'] = sanitize_text_field( $name_val );

        $last_name_val = $fields['field_f8e343f'] ?? '';
        if ( ! empty( $last_name_val ) ) $contact['lastName'] = sanitize_text_field( $last_name_val );

        $phone_val = $fields['field_25fc363'] ?? '';
        if ( ! empty( $phone_val ) ) $contact['phone'] = sanitize_text_field( $phone_val );

        $address_val = $fields['id_pola_adres_renta'] ?? ''; // UZUPEŁNIJ ID!
        if ( ! empty( $address_val ) ) $contact['address'] = [ 'address' => sanitize_text_field( $address_val ) ];
        else $contact['address'] = new stdClass();

        $custom_properties = [];
        $dob_val = $fields['field_fb37b9a'] ?? '';
        if ( ! empty( $dob_val ) ) {
            $date_value = strtotime( sanitize_text_field( $dob_val ) );
            if ( $date_value ) $custom_properties[] = [ 'name' => 'data_urodzenia', 'type' => 'DATE', 'value' => date( 'Ymd', $date_value ) ];
        }
        $dob_spouse_val = $fields['field_6565ffb'] ?? '';
        if ( ! empty( $dob_spouse_val ) ) {
            $date_value = strtotime( sanitize_text_field( $dob_spouse_val ) );
            if ( $date_value ) $custom_properties[] = [ 'name' => 'data_urodzenia_malzonek', 'type' => 'DATE', 'value' => date( 'Ymd', $date_value ) ];
        }

        $properties = [];
        if ( isset( $fields['field_050d4ae'] ) ) $properties['nieruchomosc'] = sanitize_text_field( $fields['field_050d4ae'] );
        if ( isset( $fields['field_9af13a2'] ) ) $properties['metraz'] = (int) sanitize_text_field( $fields['field_9af13a2'] );
        if ( isset( $fields['field_02da033'] ) ) $properties['powierzchnia_dzialka_dom'] = (int) sanitize_text_field( $fields['field_02da033'] );
        if ( isset( $fields['field_890ea9d'] ) ) $properties['wartosc_nieruchomosc'] = (float) sanitize_text_field( $fields['field_890ea9d'] );
        if ( isset( $fields['field_41c65d9'] ) ) $properties['miesieczny_czynsz'] = (float) sanitize_text_field( $fields['field_41c65d9'] );
        if ( isset( $fields['field_bee6c0e'] ) ) $properties['zobowiazania'] = sanitize_text_field( $fields['field_bee6c0e'] );
        if ( isset( $fields['field_50bfe95'] ) ) $properties['uwagi'] = sanitize_textarea_field( $fields['field_50bfe95'] );

        $consent_details = [];
        $current_millis = round( microtime( true ) * 1000 ); 
        if ( ! empty( $fields['field_82a7e35'] ) ) $consent_details[] = [ 'consentName' => 'ZGODA_OBSLUGA_ZAPYTANIA', 'consentAccept' => true, 'agreementDate' => $current_millis, 'optOut' => false, 'consentDescriptionId' => 5141 ];
        if ( ! empty( $fields['field_ffa47d0'] ) ) $consent_details[] = [ 'consentName' => 'ZGODA_URZADZENIA', 'consentAccept' => true, 'agreementDate' => $current_millis, 'optOut' => false, 'consentDescriptionId' => 5142 ];
        if ( ! empty( $fields['klauzulainfo'] ) ) $consent_details[] = [ 'consentName' => 'ZGODA_KLAUZULA', 'consentAccept' => true, 'agreementDate' => $current_millis, 'optOut' => false, 'consentDescriptionId' => 5143 ];

        return $this->build_salesmanago_request_body( $client_id, $api_secret_for_sha, $owner_email, $api_key_for_request, $fixed_sha, $contact, $properties, $custom_properties, $consent_details, 'WWW_WNIOSEK_RENTA' );
    }

    private function build_salesmanago_request_body( $client_id, $api_secret_for_sha, $owner_email, $api_key_for_request, $fixed_sha, $contact_data, $properties, $custom_properties, $consent_details, $tag_value ) {
        $sign = $fixed_sha;

        $request_body = [
            'clientId' => $client_id,
            'apiKey' => $api_key_for_request,
            'sha' => $sign,
            'owner' => $owner_email,
            'contact' => $contact_data,
            'forceOptIn' => true,
            'forceOptOut' => false,
            'forcePhoneOptIn' => true,
            'tags' => [$tag_value],
            'consentDetails' => $consent_details,
        ];

        if ( ! empty( $properties ) ) {
            $request_body['properties'] = $properties;
        }
        if ( ! empty( $custom_properties ) ) {
            $request_body['customProperties'] = $custom_properties;
        }

        return $request_body;
    }

    private function send_to_salesmanago( $data ) {
        $body = wp_json_encode( $data );
        error_log( 'FHD Salesmanago Integration (Complete): Sending JSON: ' . $body );

        $args = [
            'body' => $body,
            'headers' => [ 'Content-Type' => 'application/json', 'Accept' => 'application/json' ],
            'timeout' => 10, 'redirection' => 5, 'blocking' => true, 'sslverify' => true, 'data_format' => 'body',
        ];

        $response = wp_remote_post( self::SALESMANAGO_API_URL, $args );

        if ( is_wp_error( $response ) ) {
            error_log( 'FHD Salesmanago Integration Error (Complete): Could not connect to Salesmanago API. ' . $response->get_error_message() );
        } else {
            $body = wp_remote_retrieve_body( $response );
            $response_code = wp_remote_retrieve_response_code( $response );
            if ( $response_code === 200 ) {
                $response_data = json_decode( $body, true );
                if ( isset( $response_data['success'] ) && $response_data['success'] === true ) {
                    error_log( 'FHD Salesmanago Integration (Complete): Data sent successfully to Salesmanago. Response: ' . $body );
                } else {
                    error_log( 'FHD Salesmanago Integration Error (Complete): Salesmanago API returned error: ' . $body );
                }
            } else {
                error_log( 'FHD Salesmanago Integration Error (Complete): Salesmanago API request failed with status ' . $response_code . '. Response body: ' . $body );
            }
        }
    }
}


if ( ! class_exists( 'FH_Dom_Salesmanago_Action_Complete' ) && class_exists( '\ElementorPro\Modules\Forms\Classes\Action_Base' ) ) {
    class FH_Dom_Salesmanago_Action_Complete extends \ElementorPro\Modules\Forms\Classes\Action_Base {

        public function get_name() {
            return 'salesmanago';
        }

        public function get_label() {
            return esc_html__( 'Salesmanago (Final)', 'textdomain-final-integration' );
        }

        public function register_settings_section( $widget ) {
        }

        public function on_export( $element ) {
            return $element;
        }

        public function run( $record, $ajax_handler ) {
            error_log( 'Salesmanago Action (Final): run() method called by Elementor.' );

            $integration_instance = new FH_Dom_Salesmanago_Integration_Complete();
            $integration_instance->handle_salesmanago_action( $record, $ajax_handler );
        }
    }
} else {
    error_log( 'FHD Salesmanago Integration Error (Final): Class ElementorPro\Modules\Forms\Classes\Action_Base not found or FH_Dom_Salesmanago_Action_Complete already exists.' );
}

add_action('elementor_pro/init', function() {
    if ( class_exists( '\ElementorPro\Plugin' ) && \ElementorPro\Plugin::instance()->modules_manager ) {
        $forms_module = \ElementorPro\Plugin::instance()->modules_manager->get_modules( 'forms' );
        if ( $forms_module && class_exists( 'FH_Dom_Salesmanago_Action_Complete' ) ) {
            $forms_module->add_form_action( 'salesmanago', new FH_Dom_Salesmanago_Action_Complete() );
            error_log( 'FHD Salesmanago Integration (Final): Action "salesmanago" registered successfully via elementor_pro/init.' );
        } else {
            error_log( 'FHD Salesmanago Integration Error (Final): Elementor Pro Forms module or FH_Dom_Salesmanago_Action_Complete not fully ready during elementor_pro/init registration.' );
        }
    } else {
        error_log( 'FHD Salesmanago Integration Error (Final): Elementor Pro Plugin or Modules Manager not available during elementor_pro/init.' );
    }
}, 999 );

add_action( 'after_setup_theme', function() {
    new FH_Dom_Salesmanago_Integration_Complete();
}, 10 );