/* Get days ext ( eg. for 1st, 2nd, 3rd, 4th, etc ) */
export function days_ext( day ) {
    if ( day > 3 && day < 21) { 
        return 'th';
    }
    switch ( day % 10 ) {
      case 1:  
        return "st";
      case 2:  
        return "nd";
      case 3:  
        return "rd";
      default: 
        return "th";
    }
}

/* Get month names */
export function month_names( val ) {
    const monthNames = ["", "Jan", "Feb", "Mar", "Apr", "May", "Jun","Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
    return ( Number( val ) ) ? monthNames[ val ] : ''
}

/* Set string maximum length */
export function length( str ) {
    let max_length = 125;
    if ( max_length == str.substring( 0, max_length ).length ) {
        return str.substring( 0, max_length ) + '...';
    } else {
        return str;
    }
}

/* Strip any html from string */
export function strip( html ){
    let doc = new DOMParser().parseFromString( html, 'text/html' );
    let str = doc.body.textContent
        str = str.replaceAll( '\\r', '' )
        str = str.replaceAll( '\\n', '' )
        str = str.replaceAll( '<\\/h4>', '' )
        str = str.replaceAll( '\\/', '/' )

    return str || "";
}

/* Set all words in string with each first letter as Caps */
export function first_letter_capital( str ){
	/* Split the str words */
	let words = str.split("-");
	/* Capitalize each word in string */
	words = words.map((word) => {
		if (word[0]) { 
			return word[0].toUpperCase() + word.substring(1); 
		}
	}).join("-");
	/* Split the section words */
	words = str.split("_");
	/* Capitalize each word in string */
	words = words.map((word) => {
		if (word[0]) { 
			return word[0].toUpperCase() + word.substring(1); 
		}
	}).join("-");
	
	/* Return string */
	return words.replace(/-/gi," ").replace(/_/gi," ");
}
