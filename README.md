# Tsumiki. MODulate for Joomla!

**English** | [日本語](README-ja.md)

## Features

Tsumiki. MODulate is an extension for Joomla! 5/6. That enables registered users to customize their module layout on the frontend.  
Once published in a module position, it activates the following features for all other modules in that same position:

- Show/Hide Modules: Easily toggle the visibility of individual modules.
- Drag-and-Drop Reordering: Rearrange the display order intuitively.
- Per-User Settings: Save layout preferences for each logged-in user.
- Granular Admin Control: Enable or disable visibility and reordering permissions per module from the backend.
- Flexible Scope Settings: Specify the scope for applying and retaining changes—by menu item, by individual module, or across the entire position.

## Requirements

- Joomla 5.4 or later

## Installation

1. Download the package [latest release](https://github.com/tsumiki-labs/modulate/releases/latest).
2. In the Joomla Administrator, go to System → Install → Extensions and install the extension package.  
3. Enable the System - Tsumiki. MODulate plugin.

## Usage

Add the Tsumiki. MODulate module to the module position where you want users to be able to customize modules on the frontend (assign it to pages and publish/enable it just like any other module).  
Simply adding this module will display an edit button in that module position, allowing users to manage the modules.

## Show/Hide and Reordering Permissions per Module

- A Tsumiki. MODulate settings tab is added to each module, where you can configure whether users are allowed to show/hide or reorder it.
- If reordering is disabled for a module, its order cannot be changed, and other modules cannot be moved past it.
  - Disabling reordering for the first or last module allows them to act as a fixed header or footer.
  - Disabling reordering for a module in the middle allows it to act as a divider to group modules.

## Tsumiki. MODulate Module Settings

### Display the layout settings button

Specify how the module behaves in the position where it is placed:

- **Make this position editable**: Does not display an edit button, but includes this position in the editable scope (used in combination with the "Edit all" button).
- **"Edit this position" button**: Displays an edit button in this position and sets the editable scope to this position only.
- **"Edit all editable positions" button**: Displays an edit button in this position and sets the editable scope to "all positions where Tsumiki. MODulate is added, including this position."
- **Only "Edit all editable positions" button**: Displays an edit button in this position and sets the editable scope to "all positions where Tsumiki. MODulate is added, excluding this position."

### Setting group

Specify the scope/group in which the user's module customizations are saved and applied:

- **Module**: Saves settings using the placed Tsumiki. MODulate module as the key. (Settings will not apply/will be reset on pages where this specific module is not assigned.)
- **Position**: Saves settings using only the module position as the key. (Settings are shared across different Tsumiki. MODulate instances as long as they are in the same position.)
- **Menu**: Saves settings using the menu item as the key. (If a user customizes modules on one page and navigates to a page under a different menu item, those settings will not carry over.)

### Default visibility

Specify the default display state when a user has not yet customized the modules:

- **Show**: Displayed by default.
- **Hide**: Hidden until the user explicitly chooses to show it in edit mode.

### Floating Buttons

Specify the placement of the Edit and Save buttons:

- **No**: The buttons are displayed inline as a standard module.
- **Near the assigned "module position"**: Floats the buttons near the module position where it is placed.
- **Fixed bottom/right**: Fixes the "Edit all" and "Save" buttons to the bottom right corner of the screen.


## License

[GNU General Public License v2.0 or later](LICENSE) (`GPL-2.0-or-later`).
