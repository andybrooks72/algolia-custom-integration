/* Import functions */
import {
	days_ext,
	month_names,
	length,
	strip,
	first_letter_capital
} from '../inc/functions.js';

/* Build posts section */
export function build_pages_section( ALGOLIA, section, posts, items_in_rows ) {

    /* Default content */
    if( posts.length < 1 ) {
        let content = ( document.getElementById( 'algolia-section-'+section ) ) ? document.getElementById( 'algolia-section-'+section ).innerHTML : ''
        return ( content ) ? content : '';
    }

    /* Reverse the array values ( so they start with the word searched for ) */
    posts.reverse()

    /* Section title */

    let results = ( posts.length == 1 ) ? ' result' : ' results';

    let content = '<div class="algolia-section-title container">'
                + '<h2 class="elementor-heading-title elementor-size-default">' + first_letter_capital( section ) + '</h2>'
				+ '<div class="elementor-divider">'
				+ '	<span class="elementor-divider-separator"></span>'
				+ '</div>'
                + '<div class="algolia-section-count">'
                + posts.length + ' ' + results
                + '</div>'
                + '</div>'
                + '<div style="clear:both;"></div>'
                + '<div class="algolia-section-container container">'
                + '<div class="row">';

    /* Section content */

    for( let i = 0; i < posts.length; i++ ) {

        /* Get acf content type to display */
        let acf_post_content = posts[i].post_content.split( 'wp:')

        for( let j = 0; j < acf_post_content.length; j++) {

            if ( j > 0 ) { /* skip the first item in array */

                acf_post_content[j] = acf_post_content[j].replace( '<!-- ', '' )
                acf_post_content[j] = acf_post_content[j].replace( ' /-->', '' )
                acf_post_content[j] = acf_post_content[j].split(" {");

                let acf_type = acf_post_content[j][0]; /* assign acf type */

                acf_post_content[j].shift();
                acf_post_content[j] = '{' + acf_post_content[j].join("{");

                try {
                    /* ACF post content result */
                    let acf_post_content_result = (  acf_post_content[j] ) ? JSON.parse( acf_post_content[j] ) : '';

                    /* Assign content based on acf type and data */
                    if ( typeof acf_post_content_result !== 'undefined' ) {

                        if ( acf_type.includes( 'acf/hero-simple' ) && acf_post_content_result.data.text.length > 0 ) {
                            posts[i].post_content = acf_post_content_result.data.text.replace(/<[^>]*>?/gm, '')
                        }

                        if ( acf_type.includes( 'acf/linked-content' ) && acf_post_content_result.data.content_0_text.length > 0 ) {
                            posts[i].post_content = acf_post_content_result.data.content_0_text.replace(/<[^>]*>?/gm, '')
                        }

                        if ( acf_type.includes( 'acf/image-or-video-and-text' ) && acf_post_content_result.data.text.length > 0 ) {
                            posts[i].post_content = acf_post_content_result.data.text.replace(/<[^>]*>?/gm, '')
                        }

                        if ( acf_type.includes( 'acf/hero-client-story' ) && acf_post_content_result.data.text.length > 0 ) {
                            posts[i].post_content = acf_post_content_result.data.text.replace(/<[^>]*>?/gm, '')
                        }

                        if ( acf_type.includes( 'acf/text' ) && acf_post_content_result.data.text_block_content.length > 0 ) {
                            posts[i].post_content = acf_post_content_result.data.text_block_content.replace(/<[^>]*>?/gm, '')
                        }

                        if ( acf_type.includes( 'acf/two-column-text' ) && acf_post_content_result.data.text.length > 0 ) {
                            posts[i].post_content = acf_post_content_result.data.text.replace(/<[^>]*>?/gm, '')
                        }

                        if ( acf_type.includes( 'acf/hero-main' ) && acf_post_content_result.data.slides_0_text.length > 0 ) {
                            posts[i].post_content = acf_post_content_result.data.slides_0_text.replace(/<[^>]*>?/gm, '')
                        }

                    } else {
                        break;
                    }
                }
                catch(err) {}
            }
        }

        let display_state  = ( i >= items_in_rows ) ? 'hidden' : 'visible';

		let no_image       = ( typeof ALGOLIA[5] === 'undefined' )
						   ? '../wp-content/plugins/algolia-custom-integration/images/no-image.jpg'
						   : decodeURIComponent( ALGOLIA[5].noImagePage )

		let featured_image = ( posts[i].featured_image[0] )
						   ? '<img class="featured-image" src="'+ posts[i].featured_image[0] + '"></img>'
						   : '<img src="' + no_image + '"></img>';

		/* Set date format */
		let post_datetime = posts[i].post_date_gmt
		let post_date     = post_datetime.split( ' ' )
		let post_ymd      = post_date[0].split( '-' )
		let post_date_val = Number( post_ymd[2] ) + days_ext( Number( post_ymd[2] ) ) + ' ' + month_names( Number ( post_ymd[1] ) ) + ' ' + post_ymd[0]

		/* Set content */
		let post_content = ( posts[i].post_excerpt.length !== 0 ) ? posts[i].post_excerpt : '';

        content += '<div class="algolia-section-'+section+'-' + i + ' aos-init aos-animate ' + display_state + ' col-md-6 col-lg-4" data-aos="fade-up">'
                + '<div class="algolia-section-content">'
                + '<a href="' + posts[i].guid + '">'+ posts[i].post_title + (posts[i].guid.includes('/broker/') ? '<small> - For Brokers only</small>' : '') + '</a>'
                /* + '<p>' + length( strip( posts[i].post_content ) ) + '</p>' */
			    + '<p>' + length( strip( post_content ) ) + '</p>'
                + '</div>'
                + '</div>';
    }

    + '</row>'

    content += '</div>'

    /* Load more button */
    if ( posts.length > items_in_rows ) {
        content += '<div class="col-12 '+section+'-show-more-button">'
				+ '<button class="algolia-section-show-more-results algolia-section-'+section+'-results">Load more</button>'
				+ '</div>'
    }

    content += '</div>'

    return content;
}