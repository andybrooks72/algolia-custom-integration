<?php
/**
 * Toggle Search Display Admin Page.
 *
 * @package Algolia_Custom_Integration
 */

/**
 * Get current search display setting.
 *
 * @return bool
 */
function algolia_get_search_display_setting() {
	$setting = get_option( 'algolia_search_display_enabled', 'true' );
	return 'true' === $setting;
}

/**
 * Handle form submission for search display toggle.
 */
function algolia_handle_toggle_submission() {
	if ( isset( $_POST['algolia_toggle_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['algolia_toggle_nonce'] ) ), 'algolia_toggle_search_display' ) ) {
		$search_display = isset( $_POST['algolia_search_display'] ) ? 'true' : 'false';
		update_option( 'algolia_search_display_enabled', $search_display );
		// Redirect to avoid resubmission and show notice.
		wp_safe_redirect( add_query_arg( 'algolia_toggle_success', '1', menu_page_url( 'algolia-toggle-search-display', false ) ) );
		exit;
	}
}

/**
 * Display success notice after saving toggle.
 */
function algolia_toggle_success_notice() {
	?>
	<div class="notice notice-success is-dismissible">
		<p><?php esc_html_e( 'Search display setting updated successfully!', 'algolia-custom-integration' ); ?></p>
	</div>
	<?php
}

/**
 * Admin page for toggling search display.
 */
function algolia_toggle_search_display_page() {
	// Handle form submission.
	algolia_handle_toggle_submission();

	// Show notice if redirected with success param.
	if ( isset( $_GET['algolia_toggle_success'] ) ) {
		algolia_toggle_success_notice();
	}

	// Get current setting.
	$is_enabled = algolia_get_search_display_setting();

	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Toggle Search Display', 'algolia-custom-integration' ); ?></h1>

		<div class="algolia-toggle-container">
			<form method="post" action="">
				<?php wp_nonce_field( 'algolia_toggle_search_display', 'algolia_toggle_nonce' ); ?>

				<div class="algolia-toggle-wrapper">
					<label class="algolia-toggle-label">
						<span class="toggle-label-text">
							<?php esc_html_e( 'Search Display Status:', 'algolia-custom-integration' ); ?>
						</span>
						<div class="toggle-switch">
							<input
								type="checkbox"
								name="algolia_search_display"
								id="algolia_search_display"
								value="1"
								<?php checked( $is_enabled, true ); ?>
							/>
							<label for="algolia_search_display" class="toggle-slider"></label>
						</div>
						<span class="toggle-status">
							<?php echo $is_enabled ? esc_html__( 'Display', 'algolia-custom-integration' ) : esc_html__( 'Hide', 'algolia-custom-integration' ); ?>
						</span>
					</label>
				</div>

				<p class="description">
					<?php esc_html_e( 'Toggle this setting to control whether the Algolia search is displayed on the frontend of your website.', 'algolia-custom-integration' ); ?>
				</p>

				<?php submit_button( __( 'Save Changes', 'algolia-custom-integration' ) ); ?>
			</form>
		</div>

		<style>
			.algolia-toggle-container {
				max-width: 600px;
				margin-top: 20px;
			}

			.algolia-toggle-wrapper {
				margin: 20px 0;
				padding: 20px;
				background: #fff;
				border: 1px solid #ccd0d4;
				border-radius: 4px;
			}

			.algolia-toggle-label {
				display: flex;
				align-items: center;
				gap: 15px;
				font-size: 16px;
				font-weight: 500;
			}

			.toggle-label-text {
				min-width: 150px;
			}

			.toggle-switch {
				position: relative;
				display: inline-block;
				width: 60px;
				height: 34px;
			}

			.toggle-switch input {
				opacity: 0;
				width: 0;
				height: 0;
			}

			.toggle-slider {
				position: absolute;
				cursor: pointer;
				top: 0;
				left: 0;
				right: 0;
				bottom: 0;
				background-color: #ccc;
				transition: 0.4s;
				border-radius: 34px;
			}

			.toggle-slider:before {
				position: absolute;
				content: "";
				height: 26px;
				width: 26px;
				left: 4px;
				bottom: 4px;
				background-color: white;
				transition: 0.4s;
				border-radius: 50%;
			}

			input:checked + .toggle-slider {
				background-color: #0073aa;
			}

			input:checked + .toggle-slider:before {
				transform: translateX(26px);
			}

			.toggle-status {
				font-weight: bold;
				color: #0073aa;
				min-width: 60px;
			}

			.description {
				margin: 15px 0;
				color: #666;
			}
		</style>

		<script>
			document.addEventListener('DOMContentLoaded', function() {
				const toggle = document.getElementById('algolia_search_display');
				const status = document.querySelector('.toggle-status');

				toggle.addEventListener('change', function() {
					status.textContent = this.checked ? '<?php echo esc_js( __( 'Display', 'algolia-custom-integration' ) ); ?>' : '<?php echo esc_js( __( 'Hide', 'algolia-custom-integration' ) ); ?>';
				});
			});
		</script>
	</div>
	<?php
}