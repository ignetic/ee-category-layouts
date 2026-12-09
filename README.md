Category Layouts
====================

ExpressionEngine 7

Create layouts for the custom fields within the admin category pages with drag and drop to create the layout.

You can access Category Layouts from the main categories menu where you will see a "Layouts" button to access it.


## Available fields ##


#### Textarea: ####

Category Layouts enables you to add editing capabilties to native category textarea fields. This includes adding an editor to the category description field. 

The available editors are:

- Textarea
- Rich Text Editors
- Wygwam


#### Input: ####

This enables you to change an input to another field type.

"Category List" field creates a select list containing the current category group's categories. This may be useful for relating the current category to another within the same category group.

An example may be where you want to add canonicalise the current category to another or create some relationship.

The available field types are:

- Text
- Email
- Number
- Category Select


#### Select: ####

"Category List" field creates a select list containing the current category group's categories.

The available field types are:

- Select
- Category Select


## Changelog ##

1.8
- Added quick edit fields feature to category listing page

1.7.4
- Removed unsetting of $_SESSION in cp_js_end which caused ussue with cp_css_end

1.7.3
- RedactorX Compatibility

1.7.1
- PHP 8.1 Fixes

1.7
- EE7 Compatibility

1.6
- EE6 Compatibility
- Added new EE6 RTE fields

1.4.5
- EE5 Compatibility

1.4.0
- Added RTE to textarea fields

1.4.2
- Added Wygwam editor to textarea fields

1.4.3
- Restricted main Category Description field
- Fixed issue with dynamically loading script disrupts RTE display

1.4.4
- Enabled Max Image Size on EE5 to display larger image 



1.9
- Quick edit on the category list: category images, with thumbnails and EE's file picker
- Quick edit: dropdown (select) fields
- Quick edit saves check permissions, the field's group and the file; values can be cleared; failures are shown

1.9.1
- Layout pages check category edit permission; saving and removing respect the site
- Settings and layouts are validated and escaped before reaching CSS and scripts

1.10
- No PHP session: the category page comes from the request, so tabs don't mix and control panel requests no longer queue behind this add-on

1.10 also drops the code for ExpressionEngine 3 to 5. Use release 1.9.1 for those versions.
