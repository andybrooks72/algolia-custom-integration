# Algolia Search Display Toggle

## Overview

This feature provides an admin interface to toggle the display of the Algolia search functionality. Currently, this is just the admin toggle control - the frontend implementation to actually hide/show the search based on this setting has not been implemented yet.

## How to Use

1. **Access the Toggle Page:**
   - Go to WordPress Admin → Algolia Search → Toggle Search Display

2. **Toggle the Setting:**
   - Use the custom toggle switch to enable or disable search display
   - **Display**: Search will be shown on the frontend (when implemented)
   - **Hide**: Search will be hidden from the frontend (when implemented)

3. **Save Changes:**
   - Click "Save Changes" to apply the setting

## Current Status

**Admin Toggle**: ✅ **Complete**
- Beautiful custom toggle interface
- Settings saved to WordPress options
- Success notifications
- Real-time status display

**Frontend Implementation**: ❌ **Not Implemented**
- Search functions currently ignore the toggle setting
- Assets still load regardless of toggle status
- No frontend changes when toggle is switched

## Technical Details

- **Option Name**: `algolia_search_display_enabled`
- **Default Value**: `true` (search is displayed by default)
- **Storage**: WordPress options table
- **Security**: Nonce verification for form submission

## Future Implementation

When you're ready to implement the frontend functionality, you'll need to:

1. **Add the setting check function** to the main plugin file
2. **Modify search functions** to return empty strings when disabled
3. **Update asset loading** to prevent CSS/JS loading when disabled
4. **Test the functionality** on the frontend

## Functions to Modify (Future)

- `algolia_search_html()` - Return empty string if disabled
- `algolia_search_fields_menu()` - Return empty string if disabled  
- `algolia_search_fields_mobile_menu()` - Return empty string if disabled
- `algolia_load_assets()` - Prevent asset loading if disabled 