/* Get taxonomy 'services'  */
export function get_taxonomy_services( taxonomy_data ) {
    if ( null === taxonomy_data || undefined === taxonomy_data ) {
        return;
    }
    let services = [];
    for( let i = 0; i < taxonomy_data.length; i++ ) {
        let o = {
            'post_title': taxonomy_data[i]['name'],
            'guid': taxonomy_data[i]['url'],
        }
        services.push(o);
    }
    return services;
}
