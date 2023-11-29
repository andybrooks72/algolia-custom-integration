<?php
/**
 * WordPress Plugin: algolia-custom-integration
 *
 * Admin Options.
 */

/**
 * Add Algolia settings page.
 *
 * @return void
 */
function add_algolia_options_page() {
	// Create new top-level menu.
	add_menu_page( 'Algolia Settings', 'Algolia Settings', 'administrator', 'algolia-settings', 'algolia_settings_page' );
	// Submenu
	add_submenu_page( 'algolia-settings', 'Algolia Reindex', 'Algolia Reindex', 'administrator', 'algolia_reindex', 'algolia_reindex_page' );
}
add_action( 'admin_menu', 'add_algolia_options_page' );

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

	// Get all Post Types.
	$args = array(
		'public'   => true,
		'_builtin' => false,
	);
	$output = 'names'; // 'names' or 'objects' (default: 'names').
	$operator = 'and'; // 'and' or 'or' (default: 'and').
	$post_types = get_post_types( $args, $output, $operator );

	// Set list of valid Post Types that are selectable.
	$valid_cpt = [];
	if ( ! empty( $post_types ) ) {
		foreach ( $post_types as $cpt ) {
			$args = array(
				'post_type' => $cpt,
				'post_status' => 'publish',
				'posts_per_page' => -1,
			);
			$posts = new WP_Query( $args );
			if ( $posts->have_posts() ) {
				$valid_cpt[ $cpt ] = $cpt;
			} else {
				unset( $cpt );
			}
		}
		$post_types = $valid_cpt;
	}

	// Remove the edited query for posts_where.
	remove_filter( 'posts_where', 'filter_where' );

	// Set form status.
	$form_updated = false;
	$form_error = false;

	// On form submit.
	if ( is_admin() && ! empty( $_POST['algolia_application_id'] ) ) {

		// Set Post Type count.
		$count = 0;
		$count = ( ! empty( $_POST['algolia_index_post_types_post'] ) ) ? $count + 1 : $count;
		$count = ( ! empty( $_POST['algolia_index_post_types_page'] ) ) ? $count + 1 : $count;
		$count = ( ! empty( $_POST['algolia_index_post_types_third_party_plugins'] ) ) ? $count + count( $_POST['algolia_index_post_types_third_party_plugins'] ) : $count;

		// Update all settings.
		update_option( 'algolia_application_id', esc_attr( $_POST['algolia_application_id'], FILTER_SANITIZE_STRING ) );
		update_option( 'algolia_admin_api_key', esc_attr( $_POST['algolia_admin_api_key'], FILTER_SANITIZE_STRING ) );
		update_option( 'algolia_search_only_api_key', esc_attr( $_POST['algolia_search_only_api_key'], FILTER_SANITIZE_STRING ) );
		update_option( 'algolia_index_name', esc_attr( $_POST['algolia_index_name'], FILTER_SANITIZE_STRING ) );
		update_option( 'algolia_max_post_types_index', (int) $_POST['algolia_max_post_types_index'] );

		// Update all images.
		update_option( 'algolia_noimage_post', esc_attr( $_POST['algolia_noimage_post'], FILTER_SANITIZE_STRING ) );
		update_option( 'algolia_noimage_page', esc_attr( $_POST['algolia_noimage_page'], FILTER_SANITIZE_STRING ) );

		// If user has not exceeded the max post types.
		if ( (int) $_POST['algolia_max_post_types_index'] >= $count ) {
			// Update Post post_types.
			$update_post = ( ! empty( $_POST['algolia_index_post_types_post'] ) ) ? $_POST['algolia_index_post_types_post'] : '';
			update_option( 'algolia_index_post_types_post', esc_attr( $update_post, FILTER_SANITIZE_STRING ) );
			// Update Page post_types.
			$update_page = ( ! empty( $_POST['algolia_index_post_types_page'] ) ) ? $_POST['algolia_index_post_types_page'] : '';
			update_option( 'algolia_index_post_types_page', esc_attr( $update_page, FILTER_SANITIZE_STRING ) );
			// Update all other post_types.
			$update_third_party_plugins = ( ! empty( $_POST['algolia_index_post_types_third_party_plugins'] ) ) ? json_encode( $_POST['algolia_index_post_types_third_party_plugins'] ) : '';
			update_option( 'algolia_index_post_types_third_party_plugins', $update_third_party_plugins );
			// Update form progress.
			$form_updated = true;
		} else {
			// Form error.
			$form_error = true;
		}
	}
	?>
	<div class="wrap">
		<h1>Algolia Settings</h1>
		<?php
		// Show notice.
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
					<th>Application ID*</th>
					<td><input type="text" name="algolia_application_id" value="<?php echo get_option( 'algolia_application_id' ); ?>" required></td>
				</tr>
				<tr>
					<th>Admin API Key*</th>
					<td><input type="text" name="algolia_admin_api_key" value="<?php echo get_option( 'algolia_admin_api_key' ); ?>" required></td>
				</tr>
				<tr>
					<th>Search-Only API Key*</th>
					<td><input type="text" name="algolia_search_only_api_key" value="<?php echo get_option( 'algolia_search_only_api_key' ); ?>" required></td>
				</tr>
				<tr>
					<th>Index Name*</th>
					<td><input type="text" name="algolia_index_name" value="<?php echo get_option( 'algolia_index_name' ); ?>" required></td>
				</tr>
				<tr>
					<th>Max. Post Type(s)</th>
					<td>
						<select name="algolia_max_post_types_index">
							<?php
							for ( $i = 0; $i < 11; $i++ ) {
								$selected = ( (int) get_option( 'algolia_max_post_types_index' ) === $i ) ? ' selected="selected" ' : '';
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
				$options = get_option( 'algolia_index_post_types_third_party_plugins' );
				$options = json_decode( $options );
				$options = (array) $options;

				// Sort order of selected 3rd party display.
				$post_types_order = array();

				if ( ! empty( $options ) ) {
					foreach ( $options as $key => $val ) {
						$post_types_order[ $key ] = $val;
					}
				}
				if ( ! empty( $post_types ) ) {
					// Add Post/Page as default CPTs.
					$post_types['post'] = 'post';
					$post_types['page'] = 'page';
					// Add all other CPTs.
					foreach ( $post_types as $key => $val ) {
						if ( ! in_array( $key, $post_types_order ) ) {
							$post_types_order[ $key ] = $val;
						}
					}
				}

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
							$img_url = ( ! empty( get_option( 'algolia_noimage_post' ) ) )
									 ? get_option( 'algolia_noimage_post' )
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
						$img_url = ( ! empty( get_option( 'algolia_noimage_page' ) ) )
								 ? get_option( 'algolia_noimage_page' )
								 : '../wp-content/plugins/algolia-custom-integration/images/no-image.jpg';
						?>
						<img class="pages-noimage" src="<?php echo $img_url; ?>" style="max-height:100px;">
						<input type="hidden" name="algolia_noimage_page" value="<?php echo $img_url; ?>"><br />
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
 * Admin notice.
 */
function admin_notice__updated( $res ) {
	$class = 'notice notice-success is-dismissible';
	$message = __( 'Settings have been updated.', 'algolia-custom-integration' );
	printf( '<div class="%1$s"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $message ) );
}

/**
 * Admin notice.
 */
function admin_notice__error( $res ) {
	$class = 'notice notice-error is-dismissible';
	$message = __( 'Error: Selected Post Types count exceed Max. Post Type(s).', 'algolia-custom-integration' );
	printf( '<div class="%1$s"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $message ) );
}

/**
 * Content for the reindex page
 *
 * @return void
 */
function algolia_reindex_page() {
	// Set default.
	$update_msg = false;

	// Check if an reindex needs to be run.
	if ( isset( $_GET['algolia_reindex'] ) ) {

		// Update exclude_post_ids.
		$algolia_exclude_wp_postids = ( ! empty( $_GET['algolia_exclude_wp_postids'] ) ) ? str_replace( ' ', '', sanitize_textarea_field( wp_unslash( $_GET['algolia_exclude_wp_postids'] ) ) ) : '';

		if ( get_option( 'algolia_exclude_wp_postids' ) ) {
			update_option( 'algolia_exclude_wp_postids', $algolia_exclude_wp_postids );
		} else {
			if ( ! empty( $algolia_exclude_wp_postids ) ) {
				add_option( 'algolia_exclude_wp_postids', $algolia_exclude_wp_postids );
			}
		}

		// Reindex the posts.
		reindex_algolia_posts();

		// Display text for action taken.
		$update_msg = '<p style="color:green;"><strong>Reindexed All Posts</strong></p>';
	}

	?>
	<div class="wrap">
		<h1>Algolia Reindex</h1>

		<div style="height:30px;">
			<?php
			if ( isset( $update_msg ) ) :
				echo $update_msg; //phpcs:ignore
			endif;
			?>
		</div>

		<form method="get" action="admin.php?page=algolia_reindex">

			<!-- Exclude specific post ids //-->
			<div style="margin-bottom: 20px;">
				<div>
					<strong>Exclude Post IDs from Index</strong><br />
					Seperate all post id values using a comma ( eg. 1,2,3 )
				</div>
				<div>
					<textarea name="algolia_exclude_wp_postids"><?php echo esc_attr( get_option( 'algolia_exclude_wp_postids' ) ); ?></textarea>
				</div>
			</div>

			<!-- Reindex posts //-->
			<div>
				<div>
					<strong>Reindex Post Types</strong>
				</div>
				<div>
					This will re-index all selected Post Types<br />
					Note: This may take up to a few minutes to complete.
					<input type="hidden" name="page" value="algolia_reindex" />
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
	// Dont trigger on revisions.
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) :
		return;
	endif;
	reindex_single_post( $post );
}
add_action( 'save_post', 'algolia_update_posts', 10, 3 );

/**
 * Reindex all the posts
 *
 * @param array $args any args to pass through.
 * @param array $assoc_args any associated args to pass through.
 * @return void
 */
function reindex_algolia_posts( $args = '', $assoc_args = '' ) {
	global $algolia, $wpdb;

	// Create algolia instance.
	// ( you can't connect unless you call this ).
	create_algolia_instance();

	$index = $algolia->initIndex( get_option( 'algolia_index_name' ) );

	$index->clearObjects()->wait();

	$paged = 1;
	$count = 0;

	do {
		// Get default WP content sections to import.
		$stack = array(
			get_option( 'algolia_index_post_types_post' ),
			get_option( 'algolia_index_post_types_page' ),
		);

		// Get 3rd party plugin content to import.
		$options = get_option( 'algolia_index_post_types_third_party_plugins' );
		$options = json_decode( $options );
		$options = array_values( (array) $options );
		foreach ( $options as $option ) {
			array_push( $stack, $option );
		}

		// Run Query.
		$posts = new WP_Query(
			array(
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'paged'          => $paged,
				'post_type'      => $stack,
				'orderby'        => array(
					'ID' => 'ASC',
				),
				'post__not_in'   => explode( ',', get_option( 'algolia_exclude_wp_postids' ) ),
			)
		);

		if ( ! $posts->have_posts() ) {
			break;
		}

		$records        = array();
		$delete_records = array();

		foreach ( $posts->posts as $post ) {

			/* Get featured image */
			$post->featured_image = wp_get_attachment_image_src( get_post_thumbnail_id( $post->ID ), 'medium' );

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
					if ( 'contact-number' === $value->meta_key ) {
						$post->phone_number = $value->meta_value;
					}
					/* Get user email address */
					if ( 'email-address' === $value->meta_key ) {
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

			if ( ! empty( $assoc_args['verbose'] ) ) {
				// WP_CLI::line( 'Serializing [' . $post->post_title . ']' );
			}

			/*
			  1. Strip HTML tags
			  2. Replace line breaks
			  3. Algolia free accounts only permit total filesize 10000
				( so we need to restrict the page content to the first 8500 characters )
			 */
			$post->post_content = str_replace( array( "\r", "\n" ), '', $post->post_content );
			$post->post_content = preg_replace( '/\[elementor-(.+)\]/sU', '', $post->post_content );
			$post->post_content = substr( strip_tags( $post->post_content ), 0, 2500 );

			/* If the total characters for all fields in this Post exceed 8500
			   ( including all CPT fields, etc ) then dont record this post */
			if ( count_array_chars( $post ) > 8500 ) {
				continue;
			}

			// Record
			$record = (array) apply_filters( 'post_to_record', $post );

			if ( ! isset( $record['objectID'] ) ) {
				$record['objectID'] = implode( '#', array( $post->post_type, $post->ID ) );
			}

			/* If post status is publish, add record to records array */
			if ( 'publish' === $post->post_status ) {
				$records[] = $record;
				$count++;
			} else {
				$delete_records[] = $record['objectID'];
				$count++;
			}
		}

		if ( ! empty( $assoc_args['verbose'] ) ) {
			// WP_CLI::line( 'Sending batch' );
		}

		$index->saveObjects( $records );

		if ( ! empty( $delete_records ) ) {
			foreach ( $delete_records as $key => $val ) {
				$index->deleteObject( $val );
			}
		}

		$paged++;

	} while ( true );

	// WP_CLI::success( "$count posts indexed in Algolia" );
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

	// Algolia excluded post ids.
	$algolia_exclude_wp_postids = explode( ',', get_option( 'algolia_exclude_wp_postids' ) );

	// If single post id is in the aloglia exclude post ids array, lets stop here.
	foreach ( $algolia_exclude_wp_postids as $key => $val ) {
		if ( (int) $val === (int) $post->ID ) {
			return;
		}
	}

	// Create algolia instance.
	// ( you can't connect unless you call this ).
	create_algolia_instance();

	$index = $algolia->initIndex( get_option( 'algolia_index_name' ) );

	/* Algolia free accounts only permit total filesize 10000 */
	if ( ! $post || 9000 < strlen( $post->post_content ) ) {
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

	if ( ! isset( $record['objectID'] ) ) {
		$record['objectID'] = implode( '#', array( $post->post_type, $post->ID ) );
	}

	/* If post status is publish, update record */
	if ( 'publish' === $post->post_status ) {
		$index->saveObject( $record );
	} else {
		/* Else, delete record */
		$index->deleteObject( $record['objectID'] );
	}
}
