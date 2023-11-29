/* Results Template */
export function template() {

	/* Get global value for window */
	let window = globalThis;

	/* Begin article content */
	let content = `<article class="algolia-section-parent-container">`

	/* Loop for all section content */
	if ( window.allSections ) {
		for ( let i = 0; i < window.allSections.length; i++ ) {
			if ( window.allSections[i] ) {
				content += `<div id="algolia-section-` + window.allSections[i].replace(/_/gi, '-') + `" class="search-result-` + window.allSections[i].replace(/_/gi, '-') + `">`
				content += `{{{` + window.allSections[i].replace(/-/gi, '_') + `_section}}} `
				content += `</div>`
			}
		}
	}

	/* End article content */
	content += `</article>`

	/* Return content */
	return content
}
