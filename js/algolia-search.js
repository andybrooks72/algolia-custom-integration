/* Import template function(s) */
import { template } from './template/results.js';

/* Import build section function(s) */
import { build } from './sections/base.js';

/* globalThis */
let window = globalThis;

/* Algolia */
let ALGOLIA = [];
let SECTIONS = [];

/* Algolia Client */
const jsScript = document.getElementById('algolia-search-js');
const url = jsScript.getAttribute('src');
const regex = /[?&]([^=#]+)=([^&#]*)/g;
let match;
while ((match = regex.exec(url))) {
	if (match[1] === 'appId') {
		ALGOLIA.push({'appId':match['2']});
	}
	if (match[1] === 'searchKey') {
		ALGOLIA.push({'searchKey':match['2']});
	}
	if (match[1] === 'indexName') {
		ALGOLIA.push({'indexName':match['2']});
	}
	if (match[1] === 'maxPostTypes') {
		ALGOLIA.push({'maxPostTypes':match['2']});
	}
	if (match[1] === 'noImagePost') {
		ALGOLIA.push({'noImagePost':match['2']});
	}
	if (match[1] === 'noImagePage') {
		ALGOLIA.push({'noImagePage':match['2']});
	}
	if (match[1] === 'postSection') {
		SECTIONS.push(match['2']);
	}
	if (match[1] === 'pageSection') {
		SECTIONS.push(match['2']);
	}	
	if (match[1] === 'allSections') {
		SECTIONS.push(match['2']);
	}
}

const searchClient = algoliasearch( 
 	ALGOLIA[0].appId,    /* Application ID */
 	ALGOLIA[1].searchKey /* Search-Only API Key */
);

/* Algolia indexName */
let indexName = ALGOLIA[2].indexName;

/* Set all sections to display */
let allSections = [];
for ( let i = 0; i < SECTIONS.length; i++) {
	/* Add Posts */
	if ( SECTIONS[i] === 'post' ) {
		allSections[i] = 'posts';
		continue;
	}
	/* Add Pages */
	if ( SECTIONS[i] === 'page' ) {
		allSections[i] = 'pages';
		continue;
	}
	/* 
	 * Add Custom Post Types 
	 * Note: 
	 * If post/page is set as CPT, then count=0
	 * If post/page is not set as CPT, then count=2
	*/
	let count = 0;
	let decoded = JSON.parse( decodeURIComponent( SECTIONS[i] ) );
		// decoded = JSON.parse(decoded)
	for ( var j in decoded ) {
		allSections[count] = decoded[j];
		count++;
	}
}

/* Set global value for allSections */
window.allSections = allSections

/* Get params from url */
const searchParams = new URLSearchParams(window.location.search);
/* Get ?s= param */
if ( searchParams.has('s') ) {
	setCookie( 'algolia_search_text', searchParams.get('s'), 1 );
	setTimeout(() => {
		document.getElementsByClassName( 'ais-SearchBox-input' )[0].value = searchParams.get('s')
	}, '50');
}

/* Instant Search */
const search = instantsearch({
  indexName: indexName,
  searchClient,
  searchFunction( helper ) {
    /* Set helper state query */
    helper.state.query = document.getElementsByClassName( 'ais-SearchBox-input' )[0].value.toLowerCase()
    if ( helper.state.query ) {
        document.getElementsByClassName( 'ais-SearchBox-input' )[0].value = helper.state.query; 
        /* Set minimum typed characters to submit search request */
        if ( helper.state.query.length > 2 ) { 
            /* Set cookie for 1 day so we can autoload the previous search result on each pageload */
			setCookie( 'algolia_search_text', helper.state.query, 1 );
            /* Search */
            helper.search();                               
        }  
        /* Set search field to current search text */
        current_search_text = helper.state.query;
    }
  },
});

/* Add Widgets */
search.addWidgets([
  instantsearch.widgets.searchBox({
    container: "#searchbox",
    searchAsYouType: true,
    placeholder: "Start typing here...",
  }),

  instantsearch.widgets.configure({
    hitsPerPage: 1000,
  }),

  instantsearch.widgets.refinementList({
    container: "#tags-list",
    attribute: "tags",
    limit: 5,
    showMore: false,
  }),

  instantsearch.widgets.hits({
    container: "#hits",
    templates: {
        item: template()
    },
    transformItems( items ) {
		/* Refresh load more */
		loadMore();
        /* Upon results, show menus for sections
        document.getElementsByClassName( 'menu-algolia-section' )[0].style.visibility = 'visible'; 
        document.getElementsByClassName( 'mobile-menu-algolia-section-title' )[0].style.visibility = 'visible'; 
        document.getElementsByClassName( 'mobile-menu-algolia-section' )[0].style.visibility = 'visible';
		*/
        /* Set search field to current search text */
        document.getElementsByClassName( 'ais-SearchBox-input' )[0].value = current_search_text; 
        /* Sort items by post_type */
        items.sort( ( a, b ) => a.post_type > b.post_type ? 1 : -1 );
		/* Set post_typeArray group(s) */
		let post_typeArray = []
		for (let i = 0; i < allSections.length; i++) {
			post_typeArray[i] = [allSections[i]]
			post_typeArray[i][allSections[i]] = []
		}
        /* Loop all items */
		let allItems = []
        for( let x = 0; x < items.length; x++ ) {
			/* Loop post_typeArray */
			for( let i = 0; i < post_typeArray.length; i++ ) {
				/* WP: Post */
				if ( 'post' === items[x].post_type ) {
					if ( post_typeArray[i]['posts'] ) {
						post_typeArray[i]['posts'].push( items[x] );
						allItems.push( items[x] )
					}
				}
				/* WP: Page */
				if ( 'page' === items[x].post_type ) {
					if ( post_typeArray[i]['pages'] ) {
						post_typeArray[i]['pages'].push( items[x] );
						allItems.push( items[x] )
					}
				}
				/* WP: Custom Post Type */
				if ( post_typeArray[i][0] === items[x].post_type ) {
					post_typeArray[i][post_typeArray[i][0]].push( items[x] );
					allItems.push( items[x] )
				}
			}
        }
		/* Build section data for each Post Type(s) */
		let allSectionsObj = {}
		for ( let i = 0; i < Number( ALGOLIA[3].maxPostTypes ); i++ ) {
			if ( allSections[i] ) {
				allSectionsObj[ allSections[i].replace( '-' , '_' ) + '_section' ] = build( ALGOLIA, allSections[i], post_typeArray[i][allSections[i]], items_in_rows );
			}
		}

		/* Return all section data results to section file(s) */
		return allItems.slice(0,1).map( result => {
			return ( 
				allSectionsObj 
			)	
		});
      },
  }),
]);
search.start();

/* Clear all search results if text length is less than 3 characters */
document.getElementsByClassName( 'ais-SearchBox-input' )[0].addEventListener('keyup', function(event) {
	const key = event.key;
	if ( document.getElementsByClassName( 'ais-SearchBox-input' )[0].value.length <= 2 ) {
		if ( document.getElementsByClassName( 'ais-Hits' )[0] ) {			
			document.getElementsByClassName( 'ais-Hits' )[0].remove()
		}
	}
});

/* Reload page if search reset icon is clicked ( if applicable ) */
function reloadPageContent() {
    setTimeout( function() {
		if ( document.getElementsByClassName( 'filters-wrapper' )[0] ) {
			document.getElementsByClassName( 'filters-wrapper' )[0].style.display = '';
		}
		if ( document.getElementsByClassName( 'archive-results' )[0] ) {
        	document.getElementsByClassName( 'archive-results' )[0].style.display = '';
		}
		if ( document.getElementsByClassName( 'pagination' )[0]) {
        	document.getElementsByClassName( 'pagination' )[0].style.display = '';
		}
        if ( document.getElementsByClassName( 'ais-Hits' )[0] ) {
            document.getElementsByClassName( 'ais-Hits' )[0].innerHTML = ''; 
        } 
    }, 100);
}
document.getElementsByClassName( 'ais-SearchBox-reset' )[0].addEventListener( 'click', reloadPageContent );

/* Set a Cookie for last search text */
function setCookie(cName, cValue, expDays) {
    let date = new Date();
    date.setTime(date.getTime() + (expDays * 24 * 60 * 60 * 1000));
    let expires = "expires=" + date.toUTCString(); // expire in one day.
        expires = "max-age=3600"                   // expire in one hour.
    document.cookie = cName + "=" + cValue + "; " + expires + "; path=/";
}

/* Get cookie for last search text */
function getCookie(cName) {
    const name = cName + "=";
    const cDecoded = decodeURIComponent(document.cookie);
    const cArr = cDecoded .split('; ');
    let res;
    cArr.forEach(val => {
        if (val.indexOf(name) === 0) res = val.substring(name.length);
    })
    return res;
}

/* Set searchbox with last search text cookie value */
document.getElementsByClassName( 'ais-SearchBox-input' )[0].value = ( getCookie( 'algolia_search_text' ) ) ? getCookie( 'algolia_search_text')  : '';

/* Reset search text cookie */
setCookie( 'algolia_search_text', '', 1 )

/* Current search text */
let current_search_text = ''

/* Set default items in rows based on window size */
let small_window_items_in_rows  = 6 // 3
let medium_window_items_in_rows = 6 // 2
let large_window_items_in_rows  = 6 // 3

/* Window resized */
let items_in_rows = 6;
function window_resized() {
    /* Get window inner width */
    let window_innerwidth = window.innerWidth;
    /* Set initial elements to show based on window size */
    /* Small window ( less than/equal to 768 pixels ) */
    if ( window_innerwidth <= 768 ) {
        items_in_rows = small_window_items_in_rows;
        /* Show menus */
        document.getElementsByClassName( 'menu-algolia-section' )[0].style.display = 'none';
        document.getElementsByClassName( 'mobile-menu-algolia-section-title' )[0].style.display = 'inline-block';
        document.getElementsByClassName( 'mobile-menu-algolia-section' )[0].style.display = 'inline-block';
    }
    /* Medium window ( greater than 768 pixels, less than 992 pixels )  */
    if ( window_innerwidth > 768 && window_innerwidth < 992 ) {
        items_in_rows = medium_window_items_in_rows;
        /* Show menus */
        document.getElementsByClassName( 'menu-algolia-section' )[0].style.display = 'inline-block';
        document.getElementsByClassName( 'mobile-menu-algolia-section-title' )[0].style.display = 'none';
        document.getElementsByClassName( 'mobile-menu-algolia-section' )[0].style.display = 'none';
    }
    /* Large window ( greater than/equal to 992 pixels )  */
    if ( window_innerwidth >= 992 ) {
        items_in_rows = large_window_items_in_rows;
        /* Show menus */
        document.getElementsByClassName( 'menu-algolia-section' )[0].style.display = 'inline-block';
        document.getElementsByClassName( 'mobile-menu-algolia-section-title' )[0].style.display = 'none';
        document.getElementsByClassName( 'mobile-menu-algolia-section' )[0].style.display = 'none';
    }
}
// window_resized();
// window.addEventListener( 'resize', window_resized );

/* On menu section title click, set which menu section(s) to display */
function getMenuLiClasses( e ) {
    /* Get all menu items */
    let lis = document.getElementsByClassName( 'menu-algolia-section' )[0].getElementsByTagName( 'li' );
    /* Loop for each menu item */
    for ( let i = 0; i < lis.length; i++ ) {
        /* Remove selected highlites */
        document.getElementsByClassName( lis[i].className )[0].classList.remove( 'menu-algolia-section-selected' );
        /* Set vals */
        let displayClassName = e.target.className.replace( 'menu-', '' )
        let itemClassName = lis[i].className.replace( 'menu-', '' )
        /* Highlite clicked menu item */
        document.getElementsByClassName( e.target.className )[0].classList.add( 'menu-algolia-section-selected' );  
        /* Reset all sections */
        if ( document.getElementById( itemClassName ) ) {
            document.getElementById( itemClassName ).style.width = "100%";
            document.getElementById( itemClassName ).style.display = "inline-block";
        }
        /* Hide all sections, only display the selected one */
        if ( ( 'menu-algolia-section-all menu-algolia-section-selected' !== displayClassName ) && displayClassName !== itemClassName ) {
            if ( document.getElementById( itemClassName ) ) {
                document.getElementById( itemClassName ).style.display = "none";
            }
        } else {
            /* If this section has no results */
            if ( document.getElementById( itemClassName ) ) {
                if( document.getElementById( itemClassName ).innerHTML.length < 2 ) {
                    document.getElementById( itemClassName ).innerHTML = 'No results'
                } 
            }
        }
        /* If 'All' is clicked, show all sections */
        if ( 'algolia-section-all menu-algolia-section-selected' === displayClassName ) {
            if ( document.getElementById( itemClassName ) ) {
                document.getElementById( itemClassName ).style.width = "100%";
                document.getElementById( itemClassName ).style.display = "inline-block";
                 /* If any section has no results, hide the section from 'All' list */
                if( document.getElementById( itemClassName ).innerHTML.includes( 'No results' ) ) {
                    document.getElementById( itemClassName ).style.display = "none";
                } 
            }            
        }
    }
    /* Highlite clicked menu item */
    document.getElementsByClassName( e.target.className )[0].classList.add( 'menu-algolia-section-selected' ); 
}
// document.getElementsByClassName( 'menu-algolia-section' )[0].addEventListener( 'click', getMenuLiClasses );

/* Set 'load more' for results */
function loadMore() {
	setTimeout(() => {
		/* Loop for all sections */
		for ( let j = 0; j < allSections.length; j++ ) {
			/* On 'load more' button click */
			if ( document.getElementsByClassName( 'algolia-section-'+allSections[j]+'-results' ).length > 0 ) {
				document.getElementsByClassName( 'algolia-section-'+allSections[j]+'-results' )[0].addEventListener('click', function(){
					/* WP news-articles parent name is insights-news */
					let parentId = 'algolia-section-'+allSections[j];
					if (parentId == 'algolia-section-news-articles') {
						parentId = 'algolia-section-insights-news';
					}
					/* Count total items and visible items */
					let count_visible = document.getElementById(parentId).querySelectorAll('.visible');
					let count_hidden = document.getElementById(parentId).querySelectorAll('.hidden');
					let total_items = count_visible.length + count_hidden.length
					/* Loop for items */
					for( let i = count_visible.length; i < ( count_visible.length + 3 ); i++ ) {
						/* Remove hidden class and add visible class */
						if ( document.getElementsByClassName('algolia-section-'+allSections[j]+'-' + i)[0] ) {
							document.getElementsByClassName('algolia-section-'+allSections[j]+'-' + i)[0].classList.remove('hidden')
							document.getElementsByClassName('algolia-section-'+allSections[j]+'-' + i)[0].classList.add('visible')
						}
						/* If we have reached max to display, remove the more button */
						if ( i > ( total_items -1 ) || i == ( total_items -1 ) ) {
							document.getElementsByClassName( allSections[j]+'-show-more-button' )[0].classList.add('hidden')
						}
					}
				}, false);
			}
		}
	}, 500);
}

/* On mobile menu select, show section */
if ( document.getElementsByClassName( 'mobile-menu-algolia-section' )[0] !== undefined ) {
	document.getElementsByClassName( 'mobile-menu-algolia-section' )[0].addEventListener( 'change', function() {
		var items = document.getElementsByClassName( 'menu-algolia-section' )[0];
		for ( var i = 0; i < items.childNodes.length; i++ ) {
			/* Set variables */
			var selected_item = this.value.replace( 'menu-', '' )
			var menu_item = items.childNodes[i].className.replace( 'menu-', '' )
			/* Hide menu item */
			if ( document.getElementById( menu_item ) ) {
				document.getElementById( menu_item ).style.display = 'none';
			}
			/* If single item is selected */
			if ( menu_item === selected_item ) {
				document.getElementById( selected_item ).style.width = "100%";
				document.getElementById( selected_item ).style.display = "inline-block";
				/* If this section has no results */
				if ( document.getElementById( selected_item ) ) {
					if( document.getElementById( selected_item ).innerHTML.length < 2 ) {
						document.getElementById( selected_item ).innerHTML = 'No results'
					} 
				}
			}
			/* If 'All' is clicked, show all sections */
			if ( 'algolia-section-all' === selected_item ) {
				if ( document.getElementById( menu_item ) ) {
					if( document.getElementById( menu_item ).innerHTML != 'No results' ) {
						document.getElementById( menu_item ).style.width = "100%";
						document.getElementById( menu_item ).style.display = "inline-block";
					}
				}   
			}
		}
	});
}

/* Add CSS class to default menu section ( eg. using 'All' as default menu option ) */
if ( document.getElementsByClassName( 'menu-algolia-section-all' )[0] !== undefined ) {
	document.getElementsByClassName( 'menu-algolia-section-all' )[0].classList.add( 'menu-algolia-section-selected' );

	/* Create dynamic desktop/mobile menu for allSections */
	for( let i = 0; i < allSections.length; i++ ) {
		if ( allSections[i] !== undefined ) {
			// Split string if using - character */
			let words = allSections[i].split("-");
			/* Capitalize each word in string */
			words = words.map((word) => {
				if (word[0]) { 
					return word[0].toUpperCase() + word.substring(1); 
				}
			}).join("-");
			// Split string if using _ character */
			words = allSections[i].split("_");
			/* Capitalize each word in string */
			words = words.map((word) => {
				if (word[0]) { 
					return word[0].toUpperCase() + word.substring(1); 
				}
			}).join("-");
			/* Show updated word as main menu item class and main menu item name */
			document.getElementsByClassName( 'menu-algolia-section' )[0].innerHTML += '<li class="menu-algolia-section-'+ words.toLowerCase() +'">'
																				+ words.replace(/-/gi," ").replace(/_/gi," ")
																				+ '</li>';
			/* Show updated word as mobile menu item class and mobile menu item name */																	   
			document.getElementsByClassName( 'mobile-menu-algolia-section' )[0].innerHTML += '<option value="menu-algolia-section-'+ words.toLowerCase() +'">'
																						+ words.replace(/-/gi," ").replace(/_/gi," ") 
																						+ '</option>';
		}															   
	}
}

if ( document.getElementById("toplevel_page_algolia-settings") ) {
	document.getElementById("toplevel_page_algolia-settings").children[1].childNodes[0].remove
}
