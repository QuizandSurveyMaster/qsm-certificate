<?php
/**
 * Certificate screens on the New UI (QSM 12.0.0+): the add-on page (Certificate Settings
 * and License), the quiz Certificate tab and the result's Certificate Addon tab.
 *
 * Same form fields, nonces, save handlers and script hooks as the current screens, laid
 * out with the QSM admin UI kit. On an older QSM none of this runs.
 *
 * @package qsm-certificate
 * @since 2.6.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add-on page sub-tabs. Same URLs as the current page: Certificate Settings without a
 * parameter, License with license=1.
 *
 * @since 2.6.0
 * @param string $section 'settings' or 'license'.
 * @return void
 */
function qsm_certificate_new_ui_addon_subtabs( $section ) {
	$base = array(
		'page' => 'qmn_addons',
		'tab'  => 'certificate',
	);
	$tabs = array(
		array( __( 'Certificate Settings', 'qsm-certificate' ), add_query_arg( $base, admin_url( 'admin.php' ) ), 'settings' === $section ),
		array( __( 'License', 'qsm-certificate' ), add_query_arg( array_merge( $base, array( 'license' => '1' ) ), admin_url( 'admin.php' ) ), 'license' === $section ),
	);
	echo '<nav class="qsm-ui-tabs qsm-ui-tabs-pill qsm-certificate-ui-subtabs" role="tablist" aria-label="' . esc_attr__( 'Certificate', 'qsm-certificate' ) . '">';
	foreach ( $tabs as $tab ) {
		echo '<a class="qsm-ui-tab" role="tab" href="' . esc_url( $tab[1] ) . '" aria-selected="' . ( $tab[2] ? 'true' : 'false' ) . '">' . esc_html( $tab[0] ) . '</a>';
	}
	echo '</nav>';
}

/**
 * Certificate add-on page on the New UI. The settings are saved by the same code as the
 * current page (qsm_certificate_expiration_setting_display), with the same nonce.
 *
 * @since 2.6.0
 * @return void
 */
function qsm_certificate_new_ui_addon_page() {
	$section = isset( $_GET['license'] ) ? 'license' : 'settings'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the sub-tab.
	echo '<div class="qsm-ui qsm-ui-text qsm-certificate-ui-addon">';
	qsm_certificate_new_ui_addon_subtabs( $section );
	echo '</div>';
	if ( 'license' === $section ) {
		qsm_certificate_license_form();
		return;
	}
	$license = qsm_certificate_license();
	if ( $license['expired'] ) {
		echo '<div class="qsm-ui qsm-ui-text qsm-certificate-ui-license-notice">' . qsm_certificate_license_expired_notice( $license ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by QSM_Admin_UI.
	}
	$saved = qsm_certificate_save_addon_settings();
	$settings = get_option( 'certificate_settings', array() );
	$settings = is_array( $settings ) ? $settings : array();
	$blank    = isset( $settings['certificate_id_err_msg_blank_txt'] ) ? $settings['certificate_id_err_msg_blank_txt'] : __( 'Please enter a valid Certificate ID.', 'qsm-certificate' );
	$wrong    = isset( $settings['certificate_id_err_msg_wrong_txt'] ) ? $settings['certificate_id_err_msg_wrong_txt'] : __( 'Certificate ID is not Valid', 'qsm-certificate' );
	?>
	<div class="qsm-ui qsm-ui-text qsm-certificate-ui-addon">
		<?php
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by QSM_Admin_UI.
		if ( $saved ) {
			echo QSM_Admin_UI::notice( esc_html__( 'Your certificate settings have been saved successfully!', 'qsm-certificate' ), array( 'type' => 'success' ) );
		}
		?>
		<form method="post" action="">
			<?php
			echo QSM_Admin_UI::card_open(
				array(
					'title'       => __( 'Certificate Settings', 'qsm-certificate' ),
					'description' => __( 'The certificate expiry check form and the messages it shows.', 'qsm-certificate' ),
				)
			);
			echo QSM_Admin_UI::field_row(
				array(
					'label'   => __( 'Add form with shortcode to check expiry', 'qsm-certificate' ),
					'for'     => 'qsm-certificate-expiry-shortcode',
					'help'    => __( 'Add this shortcode to a page to let visitors check whether a certificate ID is still valid.', 'qsm-certificate' ),
					'control' => '<div class="qsm-ui-w-md">' . QSM_Admin_UI::copy_field(
						array(
							'id'    => 'qsm-certificate-expiry-shortcode',
							'value' => '[quiz_expiry_check]',
						)
					) . '</div>',
				)
			);
			echo QSM_Admin_UI::field_row(
				array(
					'label'   => __( 'Error Message: Certificate ID is Blank', 'qsm-certificate' ),
					'for'     => 'certificate_id_err_msg_blank_txt',
					'control' => QSM_Admin_UI::input(
						array(
							'name'  => 'certificate_id_err_msg_blank_txt',
							'id'    => 'certificate_id_err_msg_blank_txt',
							'value' => $blank,
							'width' => 'lg',
						)
					),
				)
			);
			echo QSM_Admin_UI::field_row(
				array(
					'label'   => __( 'Error Message: Invalid Certificate ID', 'qsm-certificate' ),
					'for'     => 'certificate_id_err_msg_wrong_txt',
					'control' => QSM_Admin_UI::input(
						array(
							'name'  => 'certificate_id_err_msg_wrong_txt',
							'id'    => 'certificate_id_err_msg_wrong_txt',
							'value' => $wrong,
							'width' => 'lg',
						)
					),
				)
			);
			wp_nonce_field( 'certificate', 'certificate_nonce' );
			echo QSM_Admin_UI::card_close();
			qsm_certificate_new_ui_savebar();
			// phpcs:enable
			?>
		</form>
	</div>
	<?php
}

/**
 * Saves the add-on page settings. Same nonce, option and keys as the current page.
 *
 * @since 2.6.0
 * @return bool Whether the settings were saved.
 */
function qsm_certificate_save_addon_settings() {
	if ( ! isset( $_POST['certificate_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['certificate_nonce'] ) ), 'certificate' ) ) {
		return false;
	}
	$settings = get_option( 'certificate_settings', array() );
	$settings = is_array( $settings ) ? $settings : array();
	$settings['certificate_id_err_msg_wrong_txt'] = isset( $_POST['certificate_id_err_msg_wrong_txt'] ) ? sanitize_text_field( wp_unslash( $_POST['certificate_id_err_msg_wrong_txt'] ) ) : __( 'Certificate ID is not Valid!', 'qsm-certificate' );
	$settings['certificate_id_err_msg_blank_txt'] = isset( $_POST['certificate_id_err_msg_blank_txt'] ) ? sanitize_text_field( wp_unslash( $_POST['certificate_id_err_msg_blank_txt'] ) ) : __( 'Please enter a valid Certificate ID.', 'qsm-certificate' );
	update_option( 'certificate_settings', $settings );
	return true;
}

/**
 * Quiz "Certificate" tab on the New UI. Same field names, ids, nonce and save handler as
 * the current tab (qsm_addon_certificate_quiz_settings_tabs_content saves the post). The
 * ids the template importer and preview in js/qsm-certificate-admin.js fill are kept.
 *
 * @since 2.6.0
 * @param array $settings Saved certificate_settings merged with the defaults.
 * @return void
 */
function qsm_certificate_new_ui_quiz_tab( $settings ) {
	$default_bg = plugins_url( '../assets/default-certificate-background.png', __FILE__ );
	$background = empty( $settings['background'] ) ? $default_bg : $settings['background'];
	$on         = 'enableCertificates:1';
	$variables  = array( '%POINT_SCORE%', '%AVERAGE_POINT%', '%AMOUNT_CORRECT%', '%TOTAL_QUESTIONS%', '%CORRECT_SCORE%', '%QUIZ_NAME%', '%USER_NAME%', '%FULL_NAME%', '%USER_BUSINESS%', '%USER_PHONE%', '%USER_EMAIL%', '%CURRENT_DATE%', '%DATE_TAKEN%', '%EXPIRY_DATE%', '%CERTIFICATE_ID%', '%CONTACT_X%' );

	ob_start();
	wp_editor(
		htmlspecialchars_decode( $settings['content'], ENT_QUOTES ),
		'certificate_template',
		array(
			'editor_height' => 250,
			'textarea_rows' => 10,
		)
	);
	$editor = ob_get_clean();

	ob_start();
	do_action( 'qsm_certificate_after_variable' );
	$more_variables = ob_get_clean();

	$variable_list = '';
	foreach ( $variables as $variable ) {
		$variable_list .= '<code>' . esc_html( $variable ) . '</code>';
	}
	?>
	<div class="qsm-ui qsm-ui-text qsm-certificate-ui-quiz">
		<?php
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by QSM_Admin_UI and above.
		echo QSM_Admin_UI::notice( esc_html__( 'After enabling and configuring your certificate, add it to an email on the Emails tab or a results page on the Results Pages tab using the %CERTIFICATE_LINK% variable.', 'qsm-certificate' ), array( 'type' => 'info' ) );
		?>
		<form action="" method="post" class="qsm-certificate-ui-quiz-form">
			<?php
			echo QSM_Admin_UI::card_open(
				array(
					'title'       => __( 'Certificate', 'qsm-certificate' ),
					'description' => __( 'The certificate a user gets after taking this quiz or survey.', 'qsm-certificate' ),
				)
			);
			// enableCertificates keeps its saved values: 0 = enabled, 1 = disabled.
			echo QSM_Admin_UI::field_row(
				array(
					'label'   => __( 'Enable certificates', 'qsm-certificate' ),
					'for'     => 'enableCertificates',
					'control' => QSM_Admin_UI::toggle(
						array(
							'name'            => 'enableCertificates',
							'id'              => 'enableCertificates',
							'value'           => '0',
							'unchecked_value' => '1',
							'checked'         => '0' === (string) $settings['enabled'],
							'label'           => __( 'Enable certificates for this quiz/survey', 'qsm-certificate' ),
						)
					),
				)
			);
			echo QSM_Admin_UI::field_row(
				array(
					'label'     => __( 'Certificate Orientation', 'qsm-certificate' ),
					'top'       => true,
					'enable_if' => $on,
					'control'   => QSM_Admin_UI::choices(
						array(
							'type'     => 'radio',
							'name'     => 'certificateSize',
							'id'       => 'qsm-certificate-size',
							'inline'   => true,
							'selected' => $settings['certificate_size'],
							'options'  => array(
								'Portrait'  => __( 'Portrait', 'qsm-certificate' ),
								'Landscape' => __( 'Landscape', 'qsm-certificate' ),
							),
						)
					),
				)
			);
			echo QSM_Admin_UI::field_row(
				array(
					'label'     => __( 'Paper Size', 'qsm-certificate' ),
					'top'       => true,
					'enable_if' => $on,
					'control'   => QSM_Admin_UI::choices(
						array(
							'type'     => 'radio',
							'name'     => 'paperSize',
							'id'       => 'qsm-certificate-paper',
							'inline'   => true,
							'selected' => $settings['paper_size'],
							'options'  => array(
								'A4'     => __( 'A4 (210 × 297 mm)', 'qsm-certificate' ),
								'Letter' => __( 'Letter (216 × 279 mm)', 'qsm-certificate' ),
							),
						)
					),
				)
			);
			echo QSM_Admin_UI::field_row(
				array(
					'label'     => __( 'Select PDF Resolution', 'qsm-certificate' ),
					'for'       => 'certificate_dpi',
					'doc'       => 'https://quizandsurveymaster.com/docs/add-ons/certificate/#4_PDF_Resolution',
					'enable_if' => $on,
					'control'   => QSM_Admin_UI::select(
						array(
							'name'     => 'certificate_dpi',
							'id'       => 'certificate_dpi',
							'width'    => 'md',
							'selected' => $settings['dpi'],
							'options'  => array(
								'100' => __( '100 DPI (Low Resolution)', 'qsm-certificate' ),
								'200' => __( '200 DPI (Standard Resolution)', 'qsm-certificate' ),
								'300' => __( '300 DPI (Normal Resolution)', 'qsm-certificate' ),
								'400' => __( '400 DPI (Enhanced Resolution)', 'qsm-certificate' ),
								'600' => __( '600 DPI (High Resolution)', 'qsm-certificate' ),
								'720' => __( '720 DPI (Ultra High Resolution)', 'qsm-certificate' ),
							),
						)
					),
				)
			);
			echo QSM_Admin_UI::field_row(
				array(
					'label'     => __( 'Title', 'qsm-certificate' ),
					'for'       => 'certificate_title',
					'enable_if' => $on,
					'control'   => QSM_Admin_UI::textarea(
						array(
							'name'  => 'certificate_title',
							'id'    => 'certificate_title',
							'rows'  => 2,
							'value' => stripslashes( $settings['title'] ),
							'class' => 'qsm-certificate-ui-short',
						)
					),
				)
			);
			echo QSM_Admin_UI::field_row(
				array(
					'label'     => __( 'Content', 'qsm-certificate' ),
					'top'       => true,
					'enable_if' => $on,
					'control'   => '<div class="qsm-ui-editor qsm-certificate-ui-editor">' . $editor . '</div>'
						. '<div class="qsm-certificate-ui-vars"><span class="qsm-ui-field-label">' . esc_html__( 'Allowed Variables:', 'qsm-certificate' ) . '</span><div class="qsm-certificate-ui-var-list">' . $variable_list . '</div>' . $more_variables . '</div>',
				)
			);
			echo QSM_Admin_UI::card_close();

			echo QSM_Admin_UI::card_open(
				array(
					'title'       => __( 'Design', 'qsm-certificate' ),
					'description' => __( 'Logo, background and custom style of the certificate PDF.', 'qsm-certificate' ),
				)
			);
			echo QSM_Admin_UI::field_row(
				array(
					'label'     => __( 'URL To Logo', 'qsm-certificate' ),
					'for'       => 'certificate_logo',
					'help'      => __( 'Must be JPG, JPEG, PNG, GIF or SVG.', 'qsm-certificate' ),
					'enable_if' => $on,
					'control'   => QSM_Admin_UI::textarea(
						array(
							'name'  => 'certificate_logo',
							'id'    => 'certificate_logo',
							'rows'  => 2,
							'value' => $settings['logo'],
							'class' => 'qsm-certificate-ui-short',
						)
					),
				)
			);
			echo QSM_Admin_UI::field_row(
				array(
					'label'     => __( 'Logo Img style', 'qsm-certificate' ),
					'for'       => 'certificate_logo_style',
					'help'      => __( 'CSS properties for the logo image.', 'qsm-certificate' ),
					'enable_if' => $on,
					'control'   => QSM_Admin_UI::textarea(
						array(
							'name'  => 'certificate_logo_style',
							'id'    => 'certificate_logo_style',
							'rows'  => 2,
							'value' => $settings['logo_style'],
							'code'  => true,
							'class' => 'qsm-certificate-ui-short',
						)
					),
				)
			);
			// .qsm-certificate-background and #qsm-certificate-image are what js/qsm-certificate-admin.js updates.
			echo QSM_Admin_UI::field_row(
				array(
					'label'     => __( 'URL To Background Img', 'qsm-certificate' ),
					'for'       => 'qsm_certificate_background',
					'help'      => __( 'Must be JPG, JPEG, PNG, GIF or SVG. If no background image is provided, the default certificate background will be used automatically.', 'qsm-certificate' ),
					'enable_if' => $on,
					'control'   => '<div class="qsm-certificate-ui-background">' . QSM_Admin_UI::textarea(
						array(
							'name'  => 'certificate_background',
							'id'    => 'qsm_certificate_background',
							'rows'  => 2,
							'value' => $background,
							'class' => 'qsm-certificate-background qsm-certificate-ui-short',
						)
					) . '<img src="' . esc_url( $background ) . '" id="qsm-certificate-image" alt="' . esc_attr__( 'Background preview', 'qsm-certificate' ) . '"></div>',
				)
			);
			echo QSM_Admin_UI::field_row(
				array(
					'label'     => __( 'Custom Style', 'qsm-certificate' ),
					'for'       => 'certificate_font',
					'help'      => __( 'CSS added to the certificate PDF.', 'qsm-certificate' ),
					'doc'       => 'https://quizandsurveymaster.com/docs/add-ons/certificate/#adding-google-fonts',
					'top'       => true,
					'enable_if' => $on,
					'control'   => QSM_Admin_UI::textarea(
						array(
							'name'  => 'certificate_font',
							'id'    => 'certificate_font',
							'rows'  => 6,
							'value' => trim( htmlspecialchars_decode( $settings['certificate_font'], ENT_QUOTES ) ),
							'code'  => true,
						)
					),
				)
			);
			echo QSM_Admin_UI::card_close();

			echo QSM_Admin_UI::card_open(
				array(
					'title'       => __( 'Certificate Expiration Settings', 'qsm-certificate' ),
					'description' => __( 'When a certificate expires and how its ID starts.', 'qsm-certificate' ),
				)
			);
			echo QSM_Admin_UI::field_row(
				array(
					'label'     => __( 'Activate Expiration Settings', 'qsm-certificate' ),
					'help'      => __( 'Choosing "Expiry Days" will calculate the expiration based on the number of days, while selecting "Expiry Date" allows you to manually set a specific date.', 'qsm-certificate' ),
					'top'       => true,
					'enable_if' => $on,
					'control'   => QSM_Admin_UI::choices(
						array(
							'type'     => 'radio',
							'name'     => 'enable_expiry',
							'id'       => 'qsm-certificate-expiry',
							'inline'   => true,
							'selected' => isset( $settings['enable_expiry'] ) ? (string) $settings['enable_expiry'] : '2',
							'options'  => array(
								'2' => __( 'Never Expire', 'qsm-certificate' ),
								'1' => __( 'Expiry Date', 'qsm-certificate' ),
								'0' => __( 'Expiry Days', 'qsm-certificate' ),
							),
						)
					),
				)
			);
			echo QSM_Admin_UI::field_row(
				array(
					'label'     => __( 'Set expiry date', 'qsm-certificate' ),
					'for'       => 'expiry_date',
					'show_if'   => 'enable_expiry:1',
					'enable_if' => $on,
					'control'   => QSM_Admin_UI::input(
						array(
							'type'  => 'date',
							'name'  => 'expiry_date',
							'id'    => 'expiry_date',
							'value' => isset( $settings['expiry_date'] ) ? $settings['expiry_date'] : '',
							'width' => 'sm',
						)
					),
				)
			);
			echo QSM_Admin_UI::field_row(
				array(
					'label'     => __( 'Set expiry date in X days', 'qsm-certificate' ),
					'for'       => 'expiry_days',
					'show_if'   => 'enable_expiry:0',
					'enable_if' => $on,
					'control'   => QSM_Admin_UI::input_group(
						array(
							'width'   => 'sm',
							'suffix'  => __( 'days', 'qsm-certificate' ),
							'control' => QSM_Admin_UI::input(
								array(
									'type'  => 'number',
									'name'  => 'expiry_days',
									'id'    => 'expiry_days',
									'value' => isset( $settings['expiry_days'] ) ? $settings['expiry_days'] : '',
									'attrs' => array( 'min' => '0' ),
								)
							),
						)
					),
				)
			);
			echo QSM_Admin_UI::field_row(
				array(
					'label'     => __( 'Add Certificate Id Prefix', 'qsm-certificate' ),
					'for'       => 'prefix',
					'help'      => __( 'Spaces are removed when the ID is made.', 'qsm-certificate' ),
					'enable_if' => $on,
					'control'   => QSM_Admin_UI::input(
						array(
							'name'  => 'prefix',
							'id'    => 'prefix',
							'value' => isset( $settings['prefix'] ) ? $settings['prefix'] : '',
							'width' => 'md',
						)
					),
				)
			);
			wp_nonce_field( 'certificate', 'certificate_nonce' );
			echo QSM_Admin_UI::card_close();
			qsm_certificate_new_ui_savebar();
			// phpcs:enable
			?>
		</form>
	</div>
	<?php
	qsm_certificate_new_ui_confirm_dialogs();
}

/**
 * Save bar under the last card. It stays at the bottom of the window while the settings
 * scroll, like the other add-ons' New UI screens.
 *
 * @since 2.6.0
 * @return void
 */
function qsm_certificate_new_ui_savebar() {
	echo '<div class="qsm-ui-card-foot qsm-certificate-ui-savebar">';
	echo QSM_Admin_UI::button( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by QSM_Admin_UI.
		__( 'Save Settings', 'qsm-certificate' ),
		array(
			'variant' => 'primary',
			'type'    => 'submit',
		)
	);
	echo '</div>';
}

/**
 * Certificate Report toolbar on the New UI: search, status, quiz and submission dates,
 * laid out like the Quiz Results list. Same GET fields as the current toolbar.
 *
 * @since 2.6.0
 * @param array $enabled_quizzes quiz_id => quiz_name.
 * @param array $filters         From qsm_certificate_report_filters().
 * @return void
 */
function qsm_certificate_new_ui_report_filters( $enabled_quizzes, $filters ) {
	$statuses = array(
		'all'           => __( 'All statuses', 'qsm-certificate' ),
		'generated'     => __( 'Generated', 'qsm-certificate' ),
		'not-generated' => __( 'Not generated', 'qsm-certificate' ),
	);
	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- kit markup, escaped by QSM_Admin_UI.
	?>
	<div class="qsm-ui-table-toolbar qsm-certificate-report-filters">
		<form class="qsm-ui-row qsm-cert-filter-form" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" method="get" role="search">
			<input type="hidden" name="page" value="mlw_quiz_results">
			<input type="hidden" name="tab" value="certificate-report">
			<div class="qsm-ui-input-icon qsm-cert-search">
				<?php echo QSM_Admin_UI::icon( 'search', 'qsm-ui-icon-sm' ); ?>
				<input type="search" class="qsm-ui-input qsm-ui-input-sm" id="qsm-cert-search" placeholder="<?php esc_attr_e( 'Search certificates…', 'qsm-certificate' ); ?>" aria-label="<?php esc_attr_e( 'Search certificates', 'qsm-certificate' ); ?>">
			</div>
			<select class="qsm-ui-select qsm-ui-input-sm" id="qsm-cert-status" name="cert_status" aria-label="<?php esc_attr_e( 'Filter by status', 'qsm-certificate' ); ?>">
				<?php foreach ( $statuses as $value => $label ) { ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $filters['status'], $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php } ?>
			</select>
			<select class="qsm-ui-select qsm-ui-input-sm" id="qsm-cert-quiz" name="cert_quiz" aria-label="<?php esc_attr_e( 'Filter by quiz', 'qsm-certificate' ); ?>">
				<option value="0"><?php esc_html_e( 'All quizzes', 'qsm-certificate' ); ?></option>
				<?php foreach ( $enabled_quizzes as $quiz_id => $quiz_name ) { ?>
					<option value="<?php echo esc_attr( $quiz_id ); ?>" <?php selected( $filters['quiz_id'], $quiz_id ); ?>><?php echo esc_html( $quiz_name ); ?></option>
				<?php } ?>
			</select>
			<span class="qsm-cert-date">
				<label for="qsm-cert-from"><?php esc_html_e( 'From', 'qsm-certificate' ); ?></label>
				<input type="date" class="qsm-ui-input qsm-ui-input-sm" id="qsm-cert-from" name="cert_from" value="<?php echo esc_attr( $filters['date_from'] ); ?>" title="<?php esc_attr_e( 'Quiz submission date', 'qsm-certificate' ); ?>">
			</span>
			<span class="qsm-cert-date">
				<label for="qsm-cert-to"><?php esc_html_e( 'To', 'qsm-certificate' ); ?></label>
				<input type="date" class="qsm-ui-input qsm-ui-input-sm" id="qsm-cert-to" name="cert_to" value="<?php echo esc_attr( $filters['date_to'] ); ?>" title="<?php esc_attr_e( 'Quiz submission date', 'qsm-certificate' ); ?>">
			</span>
			<button type="submit" class="qsm-ui-btn qsm-ui-btn-sm"><?php echo QSM_Admin_UI::icon( 'filter', 'qsm-ui-icon-sm' ); ?><?php esc_html_e( 'Apply filters', 'qsm-certificate' ); ?></button>
			<?php
			echo QSM_Admin_UI::button(
				__( 'Reset', 'qsm-certificate' ),
				array(
					'variant' => 'quiet',
					'size'    => 'sm',
					'href'    => qsm_certificate_report_url(),
					'class'   => 'qsm-cert-reset',
				)
			);
			?>
		</form>
	</div>
	<?php
	// phpcs:enable
}

/**
 * Certificate Report on the New UI: the generation progress notice and the selection bar
 * with the bulk actions (same classes the list script drives).
 *
 * @since 2.6.0
 * @return void
 */
function qsm_certificate_new_ui_report_queue_and_bar() {
	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- kit markup, escaped by QSM_Admin_UI.
	?>
	<div id="qsm-cert-queue" class="qsm-ui-notice qsm-cert-queue" role="status" style="display:none;">
		<?php echo QSM_Admin_UI::icon( 'info' ); ?>
		<div class="qsm-ui-notice-body">
			<span class="spinner is-active"></span>
			<span class="qsm-cert-queue-text"></span>
		</div>
		<?php
		echo QSM_Admin_UI::button( __( 'Stop', 'qsm-certificate' ), array( 'size' => 'sm', 'class' => 'qsm-cert-queue-stop' ) );
		echo QSM_Admin_UI::button( '', array( 'size' => 'sm', 'class' => 'qsm-cert-queue-retry', 'attrs' => array( 'style' => 'display:none;' ) ) );
		?>
	</div>
	<div class="qsm-ui-board-bar qsm-cert-bulkbar" hidden>
		<span class="qsm-ui-board-count" data-qsm-cert-count aria-live="polite"></span>
		<?php
		echo QSM_Admin_UI::button( __( 'Generate certificates', 'qsm-certificate' ), array( 'class' => 'qsm-cert-bulk-btn', 'attrs' => array( 'data-qsm-cert-bulk' => 'generate' ) ) );
		echo QSM_Admin_UI::button( __( 'Delete certificates', 'qsm-certificate' ), array( 'icon' => 'trash', 'class' => 'qsm-cert-bulk-btn is-danger', 'attrs' => array( 'data-qsm-cert-bulk' => 'delete' ) ) );
		echo QSM_Admin_UI::button( __( 'Clear', 'qsm-certificate' ), array( 'variant' => 'quiet', 'class' => 'qsm-ui-board-clear', 'attrs' => array( 'data-qsm-cert-clear' => true ) ) );
		?>
	</div>
	<?php
	// phpcs:enable
}

/**
 * The confirm dialogs the add-on's scripts open instead of the browser's confirm() and
 * alert() boxes: the kit's small destructive confirm (delete) and a plain one (generate,
 * messages). Title, text and button label are filled in by qsmCertConfirm().
 *
 * @since 2.6.0
 * @return void
 */
function qsm_certificate_new_ui_confirm_dialogs() {
	static $printed = false;
	if ( $printed || ! qsm_certificate_is_new_ui() ) {
		return;
	}
	$printed = true;
	$cancel  = QSM_Admin_UI::button(
		__( 'Cancel', 'qsm-certificate' ),
		array(
			'attrs' => array(
				'data-qsm-ui-close'         => true,
				'data-qsm-ui-initial-focus' => true,
				'data-qsm-cert-cancel'      => true,
			),
			'class' => 'qsm-ui-foot-left',
		)
	);
	echo '<div class="qsm-ui qsm-certificate-ui-dialogs">';
	foreach ( array( 'qsm-cert-confirm-danger' => true, 'qsm-cert-confirm' => false ) as $id => $danger ) {
		echo QSM_Admin_UI::dialog( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by QSM_Admin_UI.
			array(
				'id'          => $id,
				'title'       => $danger ? __( 'Delete?', 'qsm-certificate' ) : __( 'Certificates', 'qsm-certificate' ),
				'description' => '<span data-qsm-cert-text></span>',
				'danger'      => $danger,
				'footer'      => $cancel . QSM_Admin_UI::button(
					$danger ? __( 'Delete', 'qsm-certificate' ) : __( 'OK', 'qsm-certificate' ),
					array(
						'variant' => $danger ? 'danger' : 'primary',
						'attrs'   => array( 'data-qsm-cert-ok' => true ),
					)
				),
			)
		);
	}
	echo '</div>';
}

/**
 * Result details "Certificate Addon" tab on the New UI: a card with the certificate's status,
 * dates and ID, a View button and Generate / Regenerate in the card footer. Same POST field,
 * nonce and generator as the current tab.
 *
 * @since 2.6.0
 * @param array $quiz_results   From qsm_certificate_build_quiz_results().
 * @param array $existing_files PDFs already generated for this result.
 * @param bool  $form_submitted Whether Generate / Regenerate was just submitted (nonce checked).
 * @return void
 */
function qsm_certificate_new_ui_result_tab( $quiz_results, $existing_files, $form_submitted ) {
	$upload = wp_upload_dir();
	$file   = '';
	if ( $form_submitted ) {
		foreach ( (array) $existing_files as $old_file ) {
			if ( is_file( $old_file ) ) {
				wp_delete_file( $old_file );
			}
		}
		$generated = qsm_addon_certificate_generate_certificate( $quiz_results, 0, true );
		if ( ! empty( $generated ) ) {
			$file = $generated;
			echo qsm_certificate_new_ui_result_notice( 'qsm-certificate-created', 'success', '<strong>' . esc_html__( 'Success!', 'qsm-certificate' ) . '</strong> ' . esc_html__( 'Your certificate has been created.', 'qsm-certificate' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above and by QSM_Admin_UI.
		} else {
			echo qsm_certificate_new_ui_result_notice( 'qsm-certificate-failed', 'danger', esc_html__( 'Failed to generate certificate. Please try again.', 'qsm-certificate' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above and by QSM_Admin_UI.
		}
	} elseif ( ! empty( $existing_files ) ) {
		$file = basename( $existing_files[0] );
	}

	$exists = '' !== $file && is_file( trailingslashit( $upload['basedir'] ) . 'qsm-certificates/' . $file );
	$url    = $exists ? $upload['baseurl'] . '/qsm-certificates/' . $file : '';
	$dash   = '<span class="qsm-cert-none">&mdash;</span>';

	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- kit markup, escaped by QSM_Admin_UI / below.
	echo QSM_Admin_UI::card_open(
		array(
			'title'       => __( 'Certificate', 'qsm-certificate' ),
			'description' => __( 'The certificate PDF for this result.', 'qsm-certificate' ),
			'id'          => 'qsm-certificate-result-card',
			'actions'     => $exists ? QSM_Admin_UI::badge( __( 'Generated', 'qsm-certificate' ), 'success' ) : QSM_Admin_UI::badge( __( 'Not generated', 'qsm-certificate' ), 'warning' ),
		)
	);
	if ( $exists ) {
		$mtime  = filemtime( trailingslashit( $upload['basedir'] ) . 'qsm-certificates/' . $file );
		$gen    = qsm_certificate_format_datetime( $mtime );
		$expiry = qsm_certificate_file_expiry( $file );
		$ids    = qsm_certificate_get_certificate_ids( array( (int) $quiz_results['result_id'] ) );
		$rows   = array(
			__( 'Generated', 'qsm-certificate' )      => esc_html( $gen['date'] . ' ' . $gen['time'] ),
			__( 'Expiry date', 'qsm-certificate' )    => $expiry ? esc_html( date_i18n( 'M j, Y', $expiry->getTimestamp() ) ) : esc_html__( 'Never expires', 'qsm-certificate' ),
			__( 'Certificate ID', 'qsm-certificate' ) => isset( $ids[ (int) $quiz_results['result_id'] ] ) ? esc_html( $ids[ (int) $quiz_results['result_id'] ] ) : $dash,
			__( 'File', 'qsm-certificate' )           => QSM_Admin_UI::button( __( 'View certificate', 'qsm-certificate' ), array( 'icon' => 'eye', 'size' => 'sm', 'href' => $url, 'attrs' => array( 'target' => '_blank' ) ) ),
		);
		foreach ( $rows as $label => $control ) {
			echo QSM_Admin_UI::field_row(
				array(
					'label'   => $label,
					'control' => '<div class="qsm-certificate-ui-result-value">' . $control . '</div>',
				)
			);
		}
	} else {
		echo '<p class="qsm-ui-small qsm-certificate-ui-result-empty">' . esc_html__( 'No certificate has been generated for this result yet.', 'qsm-certificate' ) . '</p>';
	}
	$foot  = '<form class="qsm-certificate-ui-generate" action="" method="post">' . wp_nonce_field( 'certificate', 'certificate_nonce', true, false );
	$foot .= $exists ? '<span class="qsm-ui-small qsm-ui-foot-left">' . esc_html__( 'Regenerating replaces the current PDF.', 'qsm-certificate' ) . '</span>' : '';
	$foot .= QSM_Admin_UI::button( $exists ? __( 'Regenerate Certificate', 'qsm-certificate' ) : __( 'Generate Certificate', 'qsm-certificate' ), array( 'variant' => 'primary', 'type' => 'submit' ) );
	$foot .= '</form>';
	echo QSM_Admin_UI::card_close( $foot );
	// phpcs:enable
}

/**
 * Result notice on the New UI "Certificate Addon" result tab. Keeps the id of the current
 * message box so anything that looks for it still finds it.
 *
 * @since 2.6.0
 * @param string $id      Message id.
 * @param string $type    'info', 'success', 'warning' or 'danger'.
 * @param string $message Message HTML (escaped by the caller).
 * @param string $actions Links under the message (escaped by the caller).
 * @return string
 */
function qsm_certificate_new_ui_result_notice( $id, $type, $message, $actions = '' ) {
	return '<div id="' . esc_attr( $id ) . '" class="qsm-certificate-ui-result-msg">' . QSM_Admin_UI::notice( $message, array( 'type' => $type, 'actions' => $actions ) ) . '</div>';
}

/**
 * On the New UI, loads this add-on's admin stylesheet in the page head, after the kit, on
 * the add-on page, the quiz Certificate tab and the result's Certificate Addon tab.
 * Enqueued only from the tab callback, it prints after the footer and the screen shows
 * unstyled until it loads.
 *
 * @since 2.6.0
 * @return void
 */
function qsm_certificate_new_ui_head_styles() {
	if ( ! qsm_certificate_is_new_ui() || ! defined( 'QSM_CERTIFICATE_CSS_URL' ) || ! isset( $_GET['page'], $_GET['tab'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen check.
		return;
	}
	$screen = sanitize_key( wp_unslash( $_GET['page'] ) ) . ':' . sanitize_key( wp_unslash( $_GET['tab'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen check.
	if ( in_array( $screen, array( 'qmn_addons:certificate', 'mlw_quiz_options:certificate', 'qsm_quiz_result_details:certificate-addon', 'mlw_quiz_results:certificate-report' ), true ) ) {
		// After the kit stylesheet, so this add-on's rules win over kit rules of the same weight.
		QSM_Admin_UI::enqueue();
		$deps = array( 'qsm_admin_ui_css' );
		if ( 'mlw_quiz_options:certificate' === $screen && wp_style_is( 'qsm_admin_ui_templates_css', 'registered' ) ) {
			// Core's template-library popup styles, for the certificate template popups.
			$deps[] = 'qsm_admin_ui_templates_css';
		}
		wp_enqueue_style( 'qsm_certificate_admin_style', QSM_CERTIFICATE_CSS_URL . '/qsm-certificate-admin.css', $deps, QSM_CERTIFICATE_VERSION );
	}
}
add_action( 'admin_enqueue_scripts', 'qsm_certificate_new_ui_head_styles', 20 ); // After Core (10), so the kit and Core styles print first.
