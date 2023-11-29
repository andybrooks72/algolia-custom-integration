/* Import build section function(s) */
import { build_posts_section } from './posts.js';
import { build_pages_section } from './pages.js';

/** Additional **/
import { build_team_members_section } from './team-members.js';
import { build_case_study_section } from './case-study.js';

/*
 * To add another Custom Post Type to the search results,
 *
 * 1) Add your import statement to the base.js file, replacing 
 *    the text CUSTOM with the id you reference for your Post Type.
 * 
 *    Example:
 *    import { build_CUSTOM_section } from './CUSTOM.js';
 * 
 * 2) Add your CUSTOM Post Type to the switch statement below.
 * 
 *    Example:
 *    // Custom Post Types
 *	  case 'CUSTOM':
 *         return build_CUSTOM_section( section, posts, items_in_rows )
 *
 *  3) Create a CUSTOM.js file and add your coding to display the results
 *     from that section. See the post.js and page.js files for reference.
 * 
 *  Always remember to 'Algolia Reindex' to keep search results up to date.
 * 
 *  Thats it!
 */

/* Build base sections */
export function build( ALGOLIA, section, posts, items_in_rows ) {

	/* Select Post Type */
	switch( section ) {
		/* WP Pages */
		case 'page': // Note: use 'page' for CPT, or 'pages' as default.
			return build_pages_section( ALGOLIA, section, posts, items_in_rows )
		/* WP Pages */
		case 'post': // Note: use 'post' for CPT, or 'posts' as default.
			return build_posts_section( ALGOLIA, section, posts, items_in_rows )

		/** Additional **/

		/* Team Members */
		case 'team-members':
			return build_team_members_section( ALGOLIA, section, posts, items_in_rows )
		/* Case Study */
		case 'case-study':
			return build_case_study_section( ALGOLIA, section, posts, items_in_rows ) 
	}
}
