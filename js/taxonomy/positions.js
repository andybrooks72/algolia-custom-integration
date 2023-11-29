/* Get taxonomy 'positions'  */
export function get_taxonomy_positions( taxonomy_data ) {
    if ( null === taxonomy_data || undefined === taxonomy_data ) {
        return;
    }
    let positions = '';
    let obj = JSON.parse( taxonomy_data );
    for( let i = 0; i < obj.length; i++ ) {
        if ( 'position' === obj[i]['taxonomy'] ) {
            positions += obj[i]['name'] + ', '
        }
    }
    return positions.slice( 0, -2 );
}