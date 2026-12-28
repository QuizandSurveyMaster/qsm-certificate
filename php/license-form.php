<?php
/**
 * Certificate license on the New UI (QSM 12.0.0+).
 *
 * One place that reads the license and prints the license card, so the New UI License
 * sub-tab and its expiry notice use the same rule (a key is saved and its status is
 * "valid") and the same markup. The screens for older QSM versions keep their own license
 * code and do not use this file. The form fields, classes and AJAX action are the ones
 * js/qsm-certificate-admin.js already uses.
 *
 * @package qsm-certificate
 * @since 2.6.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The saved license.
 *
 * @since 2.6.0
 * @return array {
 *     @type string $key     License key.
 *     @type bool   $active  A key is saved and its status is "valid".
 *     @type bool   $expired The active license is past its expiry date.
 *     @type string $expiry  Expiry date as saved, or ''.
 *     @type string $renew   Renewal checkout link.
 * }
 */
function qsm_certificate_license() {
	$data   = get_option( 'qsm_addon_certificate_settings', array() );
	$data   = is_array( $data ) ? $data : array();
	$key    = isset( $data['license_key'] ) ? trim( (string) $data['license_key'] ) : '';
	$status = isset( $data['license_status'] ) ? trim( (string) $data['license_status'] ) : '';
	$expiry = isset( $data['expiry_date'] ) ? (string) $data['expiry_date'] : '';
	$active = '' !== $key && 'valid' === $status;
	$now    = strtotime( gmdate( 'd-m-Y' ) );
	return array(
		'key'     => $key,
		'active'  => $active,
		'expired' => $active && '' !== $expiry && ! empty( $data['last_validate'] ) && $now > strtotime( $expiry ) && $now >= strtotime( $data['last_validate'] ),
		'expiry'  => $expiry,
		'renew'   => 'https://quizandsurveymaster.com/checkout/?edd_license_key=' . rawurlencode( $key ) . '&download_id=' . QSM_CERTIFICATE_ITEM,
	);
}

/**
 * Prints the license card for the License sub-tab: the saved key and "Change License"
 * while the license is active, otherwise the "enter your license key" form.
 *
 * @since 2.6.0
 * @return void
 */
function qsm_certificate_license_form() {
	$license = qsm_certificate_license();
	echo '<div class="qsm-ui qsm-ui-text qsm-certificate-ui-license">';
	if ( $license['active'] ) {
		wp_localize_script(
			'qsm_certificate_admin_script',
			'qsm_license_validate_obj',
			array(
				'invalid' => __( '<span class="dashicons dashicons-warning"></span><b>Incorrect License!</b> Please enter a valid license key.', 'qsm-certificate' ),
				'hold'    => __( 'Please Wait! We are validating your license', 'qsm-certificate' ),
				'empty'   => __( 'Please enter a license key.', 'qsm-certificate' ),
			)
		);
		$meta = '';
		if ( ! $license['expired'] && '' !== $license['expiry'] ) {
			/* translators: %s: expiry date. */
			$meta = sprintf( __( 'Valid till %s', 'qsm-certificate' ), date_i18n( 'd M, Y', strtotime( $license['expiry'] ) ) );
		}
		// .qsm-license-content .qsm-license-info, .qsm-certificate-licence-toggle, #qsm-certificate-license-entry and #qsm-certificate-validate-btn are what js/qsm-certificate-admin.js uses.
		$control = qsm_certificate_license_expired_notice( $license ) . '<div class="qsm-license-content qsm-certificate-validate-parent">'
			. '<div class="qsm-license-info">'
			. QSM_Admin_UI::input_group(
				array(
					'prefix_icon' => 'key',
					'width'       => 'lg',
					'control'     => QSM_Admin_UI::input(
						array(
							'value' => str_repeat( '*', 12 ) . substr( $license['key'], -4 ),
							'attrs' => array(
								'readonly'   => 'readonly',
								'aria-label' => __( 'License key', 'qsm-certificate' ),
							),
						)
					),
					'button'      => QSM_Admin_UI::button(
						__( 'Change License', 'qsm-certificate' ),
						array(
							'class' => 'qsm-certificate-licence-toggle',
							'attrs' => array( 'data-toggle' => '0' ),
						)
					),
				)
			)
			. '</div>'
			. '<form id="qsm-certificate-license-entry" action="" method="post" style="display: none;"><div class="qsm-ui-row">'
			. QSM_Admin_UI::input_group(
				array(
					'prefix_icon' => 'key',
					'width'       => 'lg',
					'control'     => QSM_Admin_UI::input(
						array(
							'name'        => 'license_key',
							'placeholder' => __( 'Enter License key', 'qsm-certificate' ),
							'attrs'       => array( 'aria-label' => __( 'License key', 'qsm-certificate' ) ),
						)
					),
					'button'      => QSM_Admin_UI::button(
						__( 'Validate', 'qsm-certificate' ),
						array(
							'variant' => 'primary',
							'type'    => 'submit',
							'attrs'   => array( 'id' => 'qsm-certificate-validate-btn' ),
						)
					),
				)
			)
			. QSM_Admin_UI::button(
				__( 'Cancel', 'qsm-certificate' ),
				array(
					'variant' => 'quiet',
					'class'   => 'qsm-certificate-licence-toggle',
					'attrs'   => array( 'data-toggle' => '1' ),
				)
			)
			. '</div><p class="qsm-validate-msg qsm-ui-help"></p></form>'
			. '</div>';
		echo QSM_Admin_UI::card( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by QSM_Admin_UI and above.
			array(
				'title'       => __( 'Certificate license', 'qsm-certificate' ),
				'description' => __( 'An active license keeps Certificate updated.', 'qsm-certificate' ),
				'actions'     => $license['expired'] ? QSM_Admin_UI::badge( __( 'Expired', 'qsm-certificate' ), 'warning' ) : QSM_Admin_UI::status( __( 'Active', 'qsm-certificate' ) ),
				'body'        => $control . ( '' !== $meta ? '<p class="qsm-ui-caption">' . esc_html( $meta ) . '</p>' : '' ),
			)
		);
	} else {
		wp_localize_script(
			'qsm_certificate_admin_script',
			'qsm_certificate_obj',
			array(
				'please_wait' => __( 'Please Wait! We are validating your license', 'qsm-certificate' ),
				'license_msg' => __( 'License Key Required.', 'qsm-certificate' ),
				'invalid'     => __( '<span class="dashicons dashicons-warning"></span><b>Incorrect License!</b> Please enter a valid license key.', 'qsm-certificate' ),
			)
		);
		// .qsm-certificate-validate-parent, .qsm-certificate-validate-license-input / -button and #qsm-certificate-license-message are what js/qsm-certificate-admin.js uses.
		$control = '<div class="qsm-license-form-parent qsm-certificate-validate-parent"><form class="qsm-validate-license qsm-ui-row" method="POST">'
			. QSM_Admin_UI::input_group(
				array(
					'prefix_icon' => 'key',
					'width'       => 'lg',
					'control'     => QSM_Admin_UI::input(
						array(
							'name'        => 'qsm_validate_license_input',
							'class'       => 'qsm-certificate-validate-license-input',
							'placeholder' => __( 'Enter your license key', 'qsm-certificate' ),
							'attrs'       => array( 'aria-label' => __( 'License key', 'qsm-certificate' ) ),
						)
					),
					'button'      => QSM_Admin_UI::button(
						__( 'Validate License', 'qsm-certificate' ),
						array(
							'variant' => 'primary',
							'type'    => 'submit',
							'class'   => 'qsm-certificate-validate-license-button',
							'attrs'   => array( 'name' => 'qsm_validate_license_button' ),
						)
					),
				)
			)
			. '</form></div>'
			. '<div id="qsm-certificate-license-message" class="qsm-ui-help" style="display: none;"><strong class="qsm-certificate-validate-license-message"></strong></div>';
		echo QSM_Admin_UI::card( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by QSM_Admin_UI and above.
			array(
				'title'       => __( 'Certificate license', 'qsm-certificate' ),
				'description' => __( 'You must activate the Certificate addon with a license key to use it with QSM Plugin.', 'qsm-certificate' ),
				'actions'     => QSM_Admin_UI::status( __( 'Not active', 'qsm-certificate' ), false ),
				'body'        => $control,
			)
		);
	}
	echo '</div>';
}

/**
 * The expired-license notice with a renewal link, or '' when the license has not expired.
 *
 * @since 2.6.0
 * @param array $license From qsm_certificate_license().
 * @return string
 */
function qsm_certificate_license_expired_notice( $license ) {
	if ( ! $license['expired'] ) {
		return '';
	}
	/* translators: %s: expiry date. */
	$message = sprintf( __( 'Your license expired on %s. Renew it to keep getting updates.', 'qsm-certificate' ), date_i18n( 'd M, Y', strtotime( $license['expiry'] ) ) );
	return QSM_Admin_UI::notice(
		esc_html( $message ) . ' <a class="qsm-license-renew" href="' . esc_url( $license['renew'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Renew license', 'qsm-certificate' ) . '</a>',
		array( 'type' => 'warning' )
	);
}
