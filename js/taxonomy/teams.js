/* Get taxonomy 'teams' */
export function get_taxonomy_teams( taxonomy_data ) {
    if ( null === taxonomy_data || undefined === taxonomy_data ) {
        return;
    }
    let teams = '';
    let obj = JSON.parse( taxonomy_data );
    for( let i = 0; i < obj.length; i++ ) {
        if ( 'team' === obj[i]['taxonomy'] ) {
            teams += obj[i]['name'] + ', '
        }
    }
    return teams.slice( 0, -2 );
}
