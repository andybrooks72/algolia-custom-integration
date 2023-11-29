/* Get taxonomy 'sectors'  */
export function get_taxonomy_sectors( taxonomy_data ) {
    if ( null === taxonomy_data || undefined === taxonomy_data ) {
        return;
    }
    let sectors = [];
    for( let i = 0; i < taxonomy_data.length; i++ ) {
        let o = {
            'post_title': taxonomy_data[i]['name'],
            'guid': taxonomy_data[i]['url'],
        }
        sectors.push(o);
    }
    return sectors;
}