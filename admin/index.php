<?php
/**
 * WordPress Plugin: algolia-custom-integration
 *
 * Admin Options.
 *
 * Display errors
 * \Algolia\AlgoliaSearch\Log\DebugLogger::enable();
 */

/**
 * Load WP Media Files for Admin.
 */
function load_wp_media_files() {
	wp_enqueue_media();
}
add_action( 'admin_enqueue_scripts', 'load_wp_media_files' );

/**
 * Algolia settings page.
 *
 * @return void
 */
function algolia_settings_page() {
	global $posts;

	// Get all Post Types.
	$args       = array(
		'public'   => true,
		'_builtin' => false,
	);
	$output     = 'names'; // 'names' or 'objects' (default: 'names').
	$operator   = 'and'; // 'and' or 'or' (default: 'and').
	$post_types = get_post_types( $args, $output, $operator );

	// Remove the edited query for posts_where.
	remove_filter( 'posts_where', 'filter_where' );

	// Set form status.
	$form_updated = false;
	$form_error   = false;

	$site_type = 'live';

	// On form submit.
	if ( is_admin() && ! empty( $_POST['algolia_application_id'] ) /* && $site_type */ ) {

		// Set Post Type count.
		$count = 0;
		$count = ( ! empty( $_POST['algolia_index_post_types_post'] ) ) ? $count + 1 : $count;
		$count = ( ! empty( $_POST['algolia_index_post_types_page'] ) ) ? $count + 1 : $count;
		$count = ( ! empty( $_POST['algolia_index_post_types_third_party_plugins'] ) ) ? $count + count( $_POST['algolia_index_post_types_third_party_plugins'] ) : $count;

		// Update all settings.
		update_option( $site_type . '_algolia_site_url', esc_attr( $_POST['algolia_site_url'], FILTER_SANITIZE_STRING ) );
		update_option( $site_type . '_algolia_application_id', esc_attr( $_POST['algolia_application_id'], FILTER_SANITIZE_STRING ) );
		update_option( $site_type . '_algolia_admin_api_key', esc_attr( $_POST['algolia_admin_api_key'], FILTER_SANITIZE_STRING ) );
		update_option( $site_type . '_algolia_search_only_api_key', esc_attr( $_POST['algolia_search_only_api_key'], FILTER_SANITIZE_STRING ) );
		update_option( $site_type . '_algolia_index_name', esc_attr( $_POST['algolia_index_name'], FILTER_SANITIZE_STRING ) );
		update_option( $site_type . '_algolia_max_post_types_index', (int) $_POST['algolia_max_post_types_index'] );

		// Update all images.
		update_option( $site_type . '_algolia_noimage_post', esc_attr( $_POST['algolia_noimage_post'], FILTER_SANITIZE_STRING ) );
		update_option( $site_type . '_algolia_noimage_page', esc_attr( $_POST['algolia_noimage_page'], FILTER_SANITIZE_STRING ) );

		// If user has not exceeded the max post types.
		if ( (int) $_POST['algolia_max_post_types_index'] >= $count ) {
			// Update Post post_types.
			$update_post = ( ! empty( $_POST['algolia_index_post_types_post'] ) ) ? $_POST['algolia_index_post_types_post'] : '';
			update_option( $site_type . '_algolia_index_post_types_post', esc_attr( $update_post, FILTER_SANITIZE_STRING ) );
			// Update Page post_types.
			$update_page = ( ! empty( $_POST['algolia_index_post_types_page'] ) ) ? $_POST['algolia_index_post_types_page'] : '';
			update_option( $site_type . '_algolia_index_post_types_page', esc_attr( $update_page, FILTER_SANITIZE_STRING ) );
			// Update all other post_types.
			$update_third_party_plugins = ( ! empty( $_POST['algolia_index_post_types_third_party_plugins'] ) ) ? json_encode( $_POST['algolia_index_post_types_third_party_plugins'] ) : '';
			update_option( $site_type . '_algolia_index_post_types_third_party_plugins', $update_third_party_plugins );
			// Update form progress.
			$form_updated = true;
		} else {
			// Form error.
			$form_error = true;
		}
	}
	?>
	<div class="wrap">
		<h1>Algolia Settings (<?php echo esc_attr( $site_type ); ?>) <small><i>v1.0.8</i></small></h1>
		<?php
		// Show ntice.
		if ( $form_updated ) {
			admin_notice__updated( 'form_updated' );
		}
		// Show notice.
		if ( $form_error ) {
			admin_notice__error( 'form_error' );
		}
		// Checked fields.
		$total = 0;
		?>
		<form method="post" action="admin.php?page=algolia-settings">
			<table class="algolia_settings form-table">
				<tr>
					<td colspan = "2" style="padding: 20px 0 0 0;">
						<h4>1) General settings for API access</h4>
					</td>
				</tr>
				<tr>
					<th>Live Site Url*</th>
					<td>
						<input type="text" name="algolia_site_url" value="<?php echo get_option( $site_type . '_algolia_site_url' ); ?>" required><br />( e.g. https://www.pepper.money )
					</td>
				</tr>	
				<tr>
					<th>Application ID*</th>
					<td><input type="text" name="algolia_application_id" value="<?php echo get_option( $site_type . '_algolia_application_id' ); ?>"></td>
				</tr>
				<tr>
					<th>Admin API Key*</th>
					<td><input type="text" name="algolia_admin_api_key" value="<?php echo get_option( $site_type . '_algolia_admin_api_key' ); ?>"></td>
				</tr>
				<tr>
					<th>Search-Only API Key*</th>
					<td><input type="text" name="algolia_search_only_api_key" value="<?php echo get_option( $site_type . '_algolia_search_only_api_key' ); ?>"></td>
				</tr>
				<tr>
					<th>Index Name*</th>
					<td><input type="text" name="algolia_index_name" value="<?php echo get_option( $site_type . '_algolia_index_name' ); ?>"></td>
				</tr>
				<tr>
					<th>Max. Post Type(s)</th>
					<td>
						<select name="algolia_max_post_types_index">
							<?php
							for ( $i = 0; $i < 11; $i++ ) {
								$selected = ( (int) get_option( $site_type . '_algolia_max_post_types_index' ) === $i ) ? ' selected="selected" ' : '';
								echo '<option value="' . $i . '" ' . $selected . '>' . $i . '</option>';
							}
							?>
						</select> How many different Post Types should be indexed?			   
					</td>
				</tr>	
				<tr>
					<td colspan = "2" style="padding: 20px 0 0 0;">
						<hr />
					</td>
				</tr>
				<tr id="post_types_start">
					<td colspan = "2" style="padding: 20px 0 0 0;">
						<h4>2) Select which Post Type you want to appear in the search result(s) and the order of appearance.</h4>
						<div class="post_type_select_error"></div>
					</td>
				</tr>

				<?php
				// Get option values for CPT & 3rd party plugins.
				$options = get_option( $site_type . '_algolia_index_post_types_third_party_plugins' );
				$options = json_decode( $options );
				$options = (array) $options;

				// Sort order of selected 3rd party display.
				$post_types_order = array();

				if ( ! empty( $options ) ) {
					foreach ( $options as $key => $val ) {
						$post_types_order[ $key ] = $val;
					}
				}
				//              if ( ! empty( $post_types ) ) {
					// Add Post/Page as default CPTs.
					$post_types['post'] = 'post';
					$post_types['page'] = 'page';
					// Add all other CPTs.
				foreach ( $post_types as $key => $val ) {
					if ( ! in_array( $key, $post_types_order ) ) {
						$post_types_order[ $key ] = $val;
					}
				}
				//              }

				// Loop for each key / value.
				foreach ( $post_types_order as $key => $value ) {
					?>
				<tr id="<?php echo $key; ?>">
					<th>
						<span onclick="moveUp(<?php echo $key; ?>)" class="up" style="cursor:pointer;">&uArr;</span>
						<span onclick="moveDown(<?php echo $key; ?>)" class="down" style="cursor:pointer;">&dArr;</span>
						<?php echo $key; ?>
					</th>
					<td>
						<?php $checked = ( in_array( $key, $options ) ) ? 'checked' : ''; ?>
						<input type="checkbox" 
								name="algolia_index_post_types_third_party_plugins[<?php echo $key; ?>]"
								value="<?php echo $value; ?>" 
								<?php echo $checked; ?>>
					</td>
				</tr>
				<?php } ?>
				<tr id="post_types_end">
					<td colspan = "2" style="padding: 20px 0 0 0;">
						Note: To include the selected Post Types in the search results, you must Reindex after saving the selected Post Types. Available Post Types for search results will only appear here and be selectable if they have at least 1 entry with the published status.
					</td>
				</tr>
				<tr>
					<td colspan = "2" style="padding: 20px 0 0 0;">
						<hr />
					</td>
				</tr>
				<tr>
					<td colspan = "2" style="padding: 20px 0 0 0;">
						<h4>3) Select the Search Result image if Post Type contains no featured image (recommended size: 300 pixels width * 200 pixels height)</h4>
					</td>
				</tr>	
				<tr>
					<th>Posts</th>
					<td>
						<div style="display:inline-block;">
							<?php
							$img_url = ( ! empty( get_option( $site_type . '_algolia_noimage_post' ) ) )
									? get_option( $site_type . '_algolia_noimage_post' )
									: '../wp-content/plugins/algolia-custom-integration/images/no-image.jpg';
							?>
							<img class="posts-noimage" src="<?php echo $img_url; ?>" style="max-height:100px;">
							<input type="hidden" name="algolia_noimage_post" value="<?php echo $img_url; ?>"><br />
							<button name="algolia_noimage_button_post" class="button button-success">Select Image</button>
						</div>
						<div style="display:inline-block;">
							<div class="post_image_preview"></div>
						</div>
					</td>
				</tr>
				<tr>
					<th>Pages</th>
					<td>
						<?php
						$img_url = ( ! empty( get_option( $site_type . '_algolia_noimage_page' ) ) )
								? get_option( $site_type . '_algolia_noimage_page' )
								: '../wp-content/plugins/algolia-custom-integration/images/no-image.jpg';
						?>
						<img class="pages-noimage" src="<?php echo esc_url( $img_url ); ?>" style="max-height:100px;">
						<input type="hidden" name="algolia_noimage_page" value="<?php echo esc_url( $img_url ); ?>"><br />
						<button name="algolia_noimage_button_page" class="button button-success">Select Image</button>
					</td>
				</tr>
				<tr>
					<td colspan="2" style="padding: 20px 0 0 0;">
						<input type="submit" id="submit_algolia_settings" name="submit_algolia_settings" value="Save Changes" class="button button-primary">
					</td>
				</tr>
			</table>
		</form>	
	</div>
	<script>
	var wp_media_dialog_field;
	function selectMedia( post_type ) {
		var custom_uploader;
		if (custom_uploader) {
			custom_uploader.open();
			return;
		}
		custom_uploader = wp.media.frames.file_frame = wp.media({
			title: 'Choose Image',
			button: {
				text: 'Choose Image'
			},
			multiple: false
		});
		custom_uploader.on('select', function() {
			attachment = custom_uploader.state().get('selection').first().toJSON();
			document.getElementsByName(post_type)[0].value = attachment.sizes.full.url

			document.getElementsByClassName('pages-noimage')[0].src = attachment.sizes.full.url;

		});
		custom_uploader.open();
	}
	document.getElementsByName('algolia_noimage_button_post')[0].addEventListener("click", function(e) {
		e.preventDefault();
		wp_media_dialog_field = document.getElementsByName('algolia_noimage_post')[0];
		selectMedia( 'algolia_noimage_post' );
	});
	document.getElementsByName('algolia_noimage_button_page')[0].addEventListener("click", function(e) {
		e.preventDefault();
		wp_media_dialog_field = document.getElementsByName('algolia_noimage_page')[0];
		selectMedia( 'algolia_noimage_page' );
	});
	const moveUp = (element) => {
		if(element.previousElementSibling) {
			if ( element.previousElementSibling.id === 'post_types_start' ) {
				document.getElementsByClassName('post_type_select_error')[0].innerHTML = 'Hint: You cannot move this Post Type any higher'
				return;
			}
			document.getElementsByClassName('post_type_select_error')[0].innerHTML = '';
			element.parentNode.insertBefore(element, element.previousElementSibling);
		}
	}
	const moveDown = (element) => {
		if(element.nextElementSibling) {
			if ( element.nextElementSibling.id === 'post_types_end' ) {
				document.getElementsByClassName('post_type_select_error')[0].innerHTML = 'Hint: You cannot move this Post Type any lower'
				return;
			}
			document.getElementsByClassName('post_type_select_error')[0].innerHTML = '';
			element.parentNode.insertBefore(element.nextElementSibling, element);
		}
	}
	</script>	
	<?php
}

/**
 * Algolia notice.
 */
function algolia_notice__error( $message ) {
	$class = 'notice notice-error is-dismissible';
	printf( '<div class="%1$s"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $message ) );
}

/**
 * Admin notice.
 */
function admin_notice__updated( $res ) {
	$class   = 'notice notice-success is-dismissible';
	$message = __( 'Settings have been updated.', 'algolia-custom-integration' );
	printf( '<div class="%1$s"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $message ) );
}

/**
 * Admin notice.
 */
function admin_notice__error( $res ) {
	$class   = 'notice notice-error is-dismissible';
	$message = __( 'Error: Selected Post Types count exceed Max. Post Type(s).', 'algolia-custom-integration' );
	printf( '<div class="%1$s"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $message ) );
}

/**
 * Admin success.
 */
function admin_notice__success() {
	$class   = 'notice notice-success is-dismissible';
	$message = __( 'Success: Reindexed all Posts.', 'algolia-custom-integration' );
	printf( '<div class="%1$s" style="color:green;"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $message ) );
}

/**
 * Admin success.
 */
function admin_notice__settings_updated() {
	$class   = 'notice notice-success is-dismissible';
	$message = __( 'Settings updated.', 'algolia-custom-integration' );
	printf( '<div class="%1$s" style="color:green;"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $message ) );
}

/**
 * Content for the reindex page
 *
 * @return void
 */
function algolia_reindex_page() {

	// Get url params.
	$url_params = ( ! empty( $_REQUEST['page'] ) ) ? explode( '-', $_REQUEST['page'] ) : '';

	// Set default.
	$update_msg = false;

	// Updating settings.
	if ( ! empty( $_REQUEST['algolia_reindex_settings'] ) ) {

		// If exclude list provided.
		if ( isset( $_POST['algolia_exclude_wp_postids'] ) ) :
			$algolia_exclude_wp_postids = str_replace( ' ', '', sanitize_textarea_field( wp_unslash( $_POST['algolia_exclude_wp_postids'] ) ) );
			update_option( 'live_algolia_exclude_wp_postids', $algolia_exclude_wp_postids );
		else :
			update_option( 'live_algolia_exclude_wp_postids', null );
		endif;

		// If debug enabled.
		if ( isset( $_POST['algolia_debug'] ) && 'on' === $_POST['algolia_debug'] ) :
			update_option( 'algolia_debug', true );
		else :
			update_option( 'algolia_debug', false );
		endif;

		// Display text for action taken.
		admin_notice__settings_updated();
	}

	// Check if an reindex needs to be run.
	if ( ! empty( $_REQUEST['algolia_reindex'] ) ) {

		// Reindex the posts.
		reindex_algolia_posts();

		// Display text for action taken.
		admin_notice__success();
	}

	?>
	<div class="wrap">
		<h1>Algolia Reindex (<?php echo esc_attr( $url_params['2'] ); ?>)</h1>

		<div style="height:30px;">
			<?php
			if ( isset( $update_msg ) ) :
				echo $update_msg; //phpcs:ignore
			endif;
			?>
		</div>

		<form method="post" action="admin.php?page=<?php echo esc_attr( $_REQUEST['page'] ); ?>">
			<!-- Exclude specific post ids //-->
			<div style="margin-bottom: 20px;">
				<h2>Reindex Settings</h2>
				<?php
				/* ?>
				<div>
					<strong>Exclude Post IDs from Index</strong><br />
					Seperate all post id values using a comma ( eg. 1,2,3 )
				</div>
				<div>
					<textarea name="algolia_exclude_wp_postids"><?php echo esc_attr( get_option( $url_params['2'] . '_algolia_exclude_wp_postids' ) ); ?></textarea>
				</div>
				<?php */
				?>
				<div>
					<?php $checked = get_option( 'algolia_debug' ) ? ' checked' : null; ?>
					<input type="checkbox" name="algolia_debug" <?php echo $checked; ?>> Enable debug to screen
				</div>
				<input type="hidden" name="algolia_reindex_settings" value="true" />
				<?php submit_button( 'Update Settings' ); ?>
			</div>
		</form>
		<hr>
		

		<form method="post" action="admin.php?page=<?php echo esc_attr( $_REQUEST['page'] ); ?>">
			<!-- Reindex posts //-->
			<div>
				<div>
					<h2>Full Site Reindex</h2>
				</div>
				<div>
					This will re-index all selected Post Types. To remove an item from search, check no index in Yoast.<br /><br />
					Note: Reindexing may take up to a few minutes to complete.
					<input type="hidden" name="page" value="<?php echo esc_attr( $_REQUEST['page'] ); ?>" />
					<input type="hidden" name="algolia_reindex" value="true" />
					<?php submit_button( 'Reindex All Posts' ); ?>
				</div>
			</div>

		</form>
	</div>

	<?php
}

/**
 * Update Algolia on every individual post save.
 */
function algolia_update_posts( $id, WP_Post $post, $update ) {
	// Only allow on the live site.
	if ( get_option( 'live_algolia_site_url' ) === get_site_url() ) :
		// Dont trigger on revisions.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) :
			return;
		endif;
		reindex_single_post( $post );
	endif;
}
// Disabled.
// add_action( 'save_post', 'algolia_update_posts', 10, 3 );

/**
 * Strip tags from a string.
 */
function strip_all_html_tags( $string, $remove_breaks = false ) {
	$string = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $string );
	$string = strip_tags( $string );

	if ( $remove_breaks ) {
		$string = preg_replace( '/[\r\n\t ]+/', ' ', $string );
	}

	return trim( $string );
}

/**
 * Reindex all the posts
 *
 * @param array $args any args to pass through.
 * @param array $assoc_args any associated args to pass through.
 * @return void
 */
function reindex_algolia_posts( $args = '', $assoc_args = '' ) {
	// Only allow on the live site.
	if ( get_option( 'live_algolia_site_url' ) === get_site_url() ) :

		$debug = get_option( 'algolia_debug' );

		global $algolia, $wpdb;

		// Create algolia instance.
		// ( you can't connect unless you call this ).
		create_algolia_instance();

		$site_type = 'live';

		$index = $algolia->initIndex( get_option( $site_type . '_algolia_index_name' ) );

		$index->clearObjects()->wait();

		$paged = 1;
		$count = 0;

		// do {
		// Get default WP content sections to import.
		$stack = array(
			'page',
			'post',
		);

		// Get 3rd party plugin content to import.
		$options = get_option( $site_type . '_algolia_index_post_types_third_party_plugins' );
		$options = json_decode( $options );
		$options = array_values( (array) $options );
		foreach ( $options as $option ) {
			array_push( $stack, $option );
		}

		// Get list of Yoast noindex postIds.
		$yoast_noindex = $wpdb->get_results(
			$wpdb->prepare( "select object_id from {$wpdb->prefix}yoast_indexable where is_robots_noindex = %d and object_id !=''", 1 )
		);

		// Reset the noindex_id values.
		$noindex_ids = '';
		update_option( $site_type . '_algolia_exclude_wp_postids', '' );
		// Loop for each Yoast noindex values.
		if ( ! empty( $yoast_noindex ) ) {
			foreach ( $yoast_noindex as $key => $val ) {
				$noindex_ids = ( empty( $noindex_ids ) ) ? $val->object_id : $noindex_ids . ',' . $val->object_id;
			}
		}

		// Count the total posts we want to index.
		$index_posts = get_posts(
			array(
				'post_type'      => array( 'post', 'page' ),
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'paged'          => $paged,
				// 'post__not_in'   => explode( ',', $noindex_ids ), // explode( ',', get_option( $site_type . '_algolia_exclude_wp_postids' ) ),
				'orderby'        => array(
					'ID' => 'ASC',
				),
			)
		);

		// Set count for looping every XXX posts.
		// eg. save 10 posts then loop and save 10 more, etc, etc.
		$posts_per_page = 300;
		$counting       = 1;
		$ip_count       = count( $index_posts );
		// Now lets loop every XXX posts.
		$paged_number = 1;
		for ( $loop_count = 0; $loop_count <= $ip_count; $loop_count++ ) {

			// Run Query.
			$index_posts = get_posts(
				array(
					'post_type'      => array( 'post', 'page' ),
					'post_status'    => 'publish',
					'posts_per_page' => $posts_per_page,
					'paged'          => $paged_number,
					// 'post__not_in'   => explode( ',', get_option( $site_type . '_algolia_exclude_wp_postids' ) ),
					'orderby'        => array(
						'ID' => 'ASC',
					),
				)
			);

			// If no posts stop.
			if ( empty( $index_posts ) ) {
				break;
			}

			// Defaults.
			$noindex            = array();
			$records            = array();
			$records_list       = array();
			$delete_records     = array();
			$exclude_wp_postids = explode( ',', get_option( $site_type . '_algolia_exclude_wp_postids' ) );

			// Loop through.
			foreach ( $index_posts as $index_post ) {
				// Make sure its a specified post type.
				if ( in_array( $index_post->post_type, $stack ) ) {

					if ( $debug ) :
						echo '<strong>' . $index_post->ID . ' - ' . $index_post->post_type . '</strong><br>';
					endif;

					// Skip any Post(s) we don't want to index.
					if ( in_array( $index_post->ID, $exclude_wp_postids ) ) {
						if ( $debug ) :
							echo 'exclude<br>';
						endif;
						continue;
					}

					// Only index public Posts.
					// ( possible admin option for the future ).
					$index_restriction = array(
						'future',
						'draft',
						'pending',
						'trash',
						'auto-draft',
						'private',
					);
					if ( in_array( $index_post->post_status, $index_restriction ) || post_password_required( $index_post->ID ) ) {
						continue;
					}

					// Get featured image.
					$index_post->featured_image = wp_get_attachment_image_src( get_post_thumbnail_id( $index_post->ID ), 'medium' );

					// Get postmeta data.
					$postmeta_data = $wpdb->get_results(
						$wpdb->prepare( "select * from {$wpdb->prefix}postmeta where post_id = %s", $index_post->ID )
					);

					if ( $debug ) :
						echo 'postmeta ';
					endif;

					// If we have postmeta data.
					if ( ! empty( $postmeta_data ) ) {

						// Loop postmeta_data.
						foreach ( $postmeta_data as $key => $value ) {

							// Get user profile image.
							if ( 'profile_image' === $value->meta_key ) {
								$index_post->profile_image = wp_get_attachment_image( $value->meta_value, 'medium' );
							}
							// Get user phone number.
							if ( 'contact-number' === $value->meta_key ) {
								$index_post->phone_number = $value->meta_value;
							}
							// Get user email address.
							if ( 'email-address' === $value->meta_key ) {
								$index_post->email = $value->meta_value;
							}
							// Get job title.
							if ( 'job-title' === $value->meta_key ) {
								$index_post->job_title = $value->meta_value;
							}
							// Get region.
							if ( 'region' === $value->meta_key ) {
								$index_post->region = $value->meta_value;
							}
							// Get linkedin profile url.
							if ( 'linkedin-profile' === $value->meta_key ) {
								$index_post->linkedin_profile = $value->meta_value;
							}

							// Get Elementor data - removing as high memory usage.
							//if ( '_elementor_data' === $value->meta_key ) {
							//  $index_post->elementor_data = \Elementor\Plugin::instance()->frontend->get_builder_content( $index_post->ID );
							//  $index_post->elementor_data = substr( strip_tags( $index_post->elementor_data ), 0, 2500 );
							//}
						}
					}

					// Get post url.
					$index_post->guid = get_permalink( $index_post->ID );

					// Get taxonomy terms.
					$taxonomy_data = $wpdb->get_results(
						$wpdb->prepare(
							"SELECT {$wpdb->prefix}term_relationships.object_id, {$wpdb->prefix}term_taxonomy.term_taxonomy_id, {$wpdb->prefix}term_taxonomy.taxonomy, {$wpdb->prefix}terms.name   
							FROM {$wpdb->prefix}term_relationships 
							LEFT JOIN {$wpdb->prefix}term_taxonomy ON {$wpdb->prefix}term_relationships.term_taxonomy_id = {$wpdb->prefix}term_taxonomy.term_taxonomy_id
							LEFT JOIN {$wpdb->prefix}terms ON {$wpdb->prefix}term_taxonomy.term_id = {$wpdb->prefix}terms.term_id
							WHERE {$wpdb->prefix}term_relationships.object_id = %s",
							$index_post->ID
						)
					);

					// If we have taxonomy data.
					if ( ! empty( $taxonomy_data ) ) {
						// Json encode the taxonomy data.
						$index_post->taxonomy_data = json_encode( $taxonomy_data );
					}

					//  1. Strip HTML tags.
					//  2. Replace line breaks.
					//  3. Algolia free accounts only permit total filesize 10000.
					//  ( so we need to restrict the page content to the first 8500 characters ).
					$index_post->post_content = str_replace( array( "\r", "\n" ), '', $index_post->post_content );
					$index_post->post_content = preg_replace( '/\[elementor-(.+)\]/sU', '', $index_post->post_content );
					$index_post->post_content = str_replace( array( '[', ']', "'", '"' ), '', $index_post->post_content );
					$index_post->post_content = substr( strip_tags( $index_post->post_content ), 0, 2500 );

					// If the total characters for all fields in this Post exceed 8500.
					// including all CPT fields, etc ) then dont record this post.
					if ( count_array_chars( $index_post ) > 8500 ) {
						continue;
					}

					// Record.
					$record = (array) apply_filters( 'post_to_record', $index_post );
					if ( $debug ) :
						echo 'filters ';
					endif;

					// Force encode as UTF-8.
					$record = mb_convert_encoding( $record, 'UTF-8', 'UTF-8' );

					if ( ! isset( $record['objectID'] ) ) {
						$record['objectID'] = implode( '#', array( $index_post->post_type, $index_post->ID ) );
					}

					// If post status is publish, add record to records array.
					if ( 'publish' === $index_post->post_status ) {
						$records[] = $record;
						++$count;
						if ( $debug ) :
							echo ' add<br>';
						endif;
						$records_list[] = $index_post->ID;
					} else {
						$delete_records[] = $record['objectID'];
						++$count;
						if ( $debug ) :
							echo ' delete<br>';
						endif;
					}
				}
			}

			if ( $debug ) :
				echo '<strong>Prepping to index posts (page: ' . $paged . '):</strong> ' . implode( ',', $records_list ) . '<br>';
			endif;

			// Save records.
			$index->saveObjects( $records );

			if ( $debug ) :
				echo ' saved<br>';
			endif;

			// Delete records by Object ID.
			if ( ! empty( $yoast_noindex ) ) {
				foreach ( $yoast_noindex as $key => $val ) {
					$index->deleteObject( 'post#' . $val->object_id );
					$index->deleteObject( 'page#' . $val->object_id );
				}
			}
			++$paged;
			++$paged_number;
		}

	endif;
}

/**
 * Count post array total chars.
 *
 * @param array $post Array.
 */
function count_array_chars( $post ) {
	$str_length = 0;
	foreach ( $post as $key => $val ) {
		if ( 'featured_image' === $key ) { // skip featured images.
			continue;
		}
		if ( ! is_array( $key ) && ! is_array( $val ) ) { // exclude arrays.
			$str_length = $str_length + ( strlen( $key ) + strlen( $val ) );
		}
	}

	return $str_length;
}

/**
 * Index single post type.
 *
 * @param array $post Array.
 */
function reindex_single_post( $post = '' ) {

	global $algolia, $wpdb;

	$site_type = 'live';

	// Algolia excluded post ids.
	$algolia_exclude_wp_postids = explode( ',', get_option( $site_type . '_algolia_exclude_wp_postids' ) );

	// If single post id is in the aloglia exclude post ids array, lets stop here.
	foreach ( $algolia_exclude_wp_postids as $key => $val ) {
		if ( (int) $val === (int) $post->ID ) {
			return;
		}
	}

	// Create algolia instance.
	// ( you can't connect unless you call this ).
	create_algolia_instance();

	$index = $algolia->initIndex( get_option( $site_type . '_algolia_index_name' ) );

	/* Algolia free accounts only permit total filesize 10000 */
	if ( ! $post || 9000 < strlen( $post->post_content ) ) {
		return;
	}

	/*
	 * Ideally, we only want to index public Posts.
	 * We may add this as an option in the future.
	 */
	$index_restriction = array(
		'future',
		'draft',
		'pending',
		'trash',
		'auto-draft',
		'private',
	);
	if ( in_array( $post->post_status, $index_restriction ) || post_password_required( $post->ID ) ) {
		return;
	}

	/* Get featured image */
	$post->featured_image = ( ! empty( $post->ID ) ) ? wp_get_attachment_image_src( get_post_thumbnail_id( $post->ID ), 'medium' ) : '';

	/* Get postmeta data */
	$postmeta_data = $wpdb->get_results(
		$wpdb->prepare( "select * from {$wpdb->prefix}postmeta where post_id = %s", $post->ID )
	);

	/* If we have postmeta data */
	if ( ! empty( $postmeta_data ) ) {

		/* Loop postmeta_data */
		foreach ( $postmeta_data as $key => $value ) {

			/* Get user profile image */
			if ( 'profile_image' === $value->meta_key ) {
				$post->profile_image = wp_get_attachment_image( $value->meta_value, 'medium' );
			}
			/* Get user phone number */
			if ( 'phone_number' === $value->meta_key ) {
				$post->phone_number = $value->meta_value;
			}
			/* Get user email address */
			if ( 'email' === $value->meta_key ) {
				$post->email = $value->meta_value;
			}
			/* Get job title */
			if ( 'job-title' === $value->meta_key ) {
				$post->job_title = $value->meta_value;
			}
			/* Get region */
			if ( 'region' === $value->meta_key ) {
				$post->region = $value->meta_value;
			}
			/* Get linkedin profile url */
			if ( 'linkedin-profile' === $value->meta_key ) {
				$post->linkedin_profile = $value->meta_value;
			}
			/* Get Elementor data */
			if ( '_elementor_data' === $value->meta_key ) {
				$post->elementor_data = Elementor\Plugin::instance()->frontend->get_builder_content( $post->ID );
				$post->elementor_data = substr( strip_tags( $post->elementor_data ), 0, 2500 );
			}
		}
	}

	/* Get postmeta data */
	$post->postmeta_data = $postmeta_data;

	/* Get post url */
	$post->guid = get_permalink( $post->ID );

	/* Get taxonomy terms */
	$taxonomy_data = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT {$wpdb->prefix}term_relationships.object_id, {$wpdb->prefix}term_taxonomy.term_taxonomy_id, {$wpdb->prefix}term_taxonomy.taxonomy, {$wpdb->prefix}terms.name 
			FROM {$wpdb->prefix}term_relationships 
			LEFT JOIN {$wpdb->prefix}term_taxonomy ON {$wpdb->prefix}term_relationships.term_taxonomy_id = {$wpdb->prefix}term_taxonomy.term_taxonomy_id
			LEFT JOIN {$wpdb->prefix}terms ON {$wpdb->prefix}term_taxonomy.term_id = {$wpdb->prefix}terms.term_id
			WHERE {$wpdb->prefix}term_relationships.object_id = %s",
			$post->ID
		)
	);

	/* If we have taxonomy data */
	if ( ! empty( $taxonomy_data ) ) {
		/* Json encode the taxonomy data */
		$post->taxonomy_data = json_encode( $taxonomy_data );
	}

	/*
		1. Strip HTML tags
		2. Replace line breaks
		3. Remove [elementor] text
		Note: Algolia free accounts only permit total filesize 10000
	*/
	$post->post_content = str_replace( array( "\r", "\n" ), '', $post->post_content );
	$post->post_content = preg_replace( '/\[elementor-(.+)\]/sU', '', $post->post_content );
	$post->post_content = substr( strip_tags( $post->post_content ), 0, 2500 );

	/* If the total characters for all fields in this Post exceed 8500
		( including all CPT fields, etc ) then dont record this post */
	if ( count_array_chars( $post ) > 8500 ) {
		exit();
	}

	$record = (array) apply_filters( 'post_to_record', $post );

	// Force encode as UTF-8.
	$record = mb_convert_encoding( $record, 'UTF-8', 'UTF-8' );

	if ( ! isset( $record['objectID'] ) ) {
		$record['objectID'] = implode( '#', array( $post->post_type, $post->ID ) );
	}

	/* If post status is publish, update record */
	if ( 'publish' === $post->post_status ) {
		try {
			$index->saveObject( $record );
		} catch ( Throwable $t ) {
			// Handle exception
		}
	} else {
		/* Else, delete record */
		$index->deleteObject( $record['objectID'] );
	}
}
