# YSE Style Options Extras

## Introduction

[Style Options](https://www.drupal.org/project/style_options) lets editors
choose styles for paragraphs and layouts, from lists that are defined in YAML
files. This module adds:

- A YAML field in the form of each paragraph type, so that site builders can
  define style options in the admin UI, and style options travel with config
  sync.
- Plugins for classes, data attributes, and inline styles with CSS variables.

## Requirements

- Drupal 11.5 or later
- PHP 8.3 or later
- [Style Options](https://www.drupal.org/project/style_options) 1.1 or later
- [Paragraphs](https://www.drupal.org/project/paragraphs) 1.23 or later
- [YAML Editor](https://www.drupal.org/project/yaml_editor) 1.3 or later.
  Composer downloads it, but installing it is optional: it adds syntax
  highlighting to the YAML field.

Sites on Drupal 10 should stay on version 2.

## Installation

Install as you would any custom Drupal module. If this repository is listed in
your project's `composer.json`:

```bash
composer require slattery/yse_style_options_extras:^3.0
drush pm:install yse_style_options_extras yaml_editor
```

Before uninstalling, empty the *Style Options Local Settings* of all paragraph
types. Otherwise they stay in the configuration, unused.

## Updating from version 2

1. Check that Paragraphs is installed. It is now a declared dependency.
2. Look for options with a `default` and a list of choices that use
   `yse_inline_pair` or `yse_data_attribute`. The default can now be the value
   of a choice. Before, only its position worked, so **pages can change** where
   the default was a value, or was position 0.
3. Look for such options without a `property` or `attribute`. They now have a
   field in the paragraph form. Before, it was missing.
4. Clear the caches. There are no database updates.

In the text of the `set_textentry` method, names with spaces, quotes, `<`, `>`,
`/` or `=` are now ignored, because they could add scripts to pages.

## Configuration

### In the form of a paragraph type

1. Go to *Structure > Paragraphs types* (`/admin/structure/paragraphs_type`) and
   edit the type.
2. Under *Behaviors*, select *Style Options*.
3. Enter the options in *Style Options Local Settings*. The structure, with
   `options:` and `contexts:`, is the same as in a file (see
   [Example](#example)).
4. Save, and clear the caches so that existing pages change.

The settings are exported with the paragraph type:

```yaml
# paragraphs.paragraphs_type.your_para_bundle.yml
behavior_plugins:
  style_options:
    enabled: true
    settings:
      options:
        accent_color:
          plugin: yse_inline_pair
          # ...
      contexts:
        paragraphs:
          your_para_bundle:
            options:
              accent_color: true
```

Names in these settings can't contain dots, because Drupal can't store them.

### In a file

Modules and themes can provide `[machine name].style_options.yml` in their root
folder. See `example.style_options.yml` for a file with comments that uses all
plugins.

### Good to know

- Options are shared by the whole site, also if they are defined in a paragraph
  type. If an option name is used twice, the lists of choices are joined, and
  one of the two definitions wins for the other settings. Use each name once.
- The position of a choice is stored (0, 1, 2, ...), not its value. Add new
  choices at the end. If you move or remove choices, existing paragraphs get
  another one.
- Position 0 is stored as "nothing chosen", so the first choice has no effect of
  its own, and a paragraph with it gets the default. Start the list with an
  empty choice, or with the default.
- With a default, an empty choice only works if it is not the first one.
- To use the YAML editor with a newer version of Ace, change its address at
  `/admin/config/development/yaml_editor`. YSE sites use
  `https://cdnjs.cloudflare.com/ajax/libs/ace/1.4.5/ace.js`.

## Plugins

All plugins use these settings:

- `label`: the title of the field.
- `description`: the help text of the field.
- `options`: a list of choices. Without it, editors enter the value themselves.
- `multiple`: if true, editors can select several choices. Their values are
  joined with spaces.
- `default`: see each plugin.

### yse_css_class

Adds classes, like the `css_class` plugin of Style Options. The class `nullify`
becomes `nullify--<option name>`, so that templates can see that a value was
deliberately nullified, and not just left empty.

- `options`: each choice needs a `class`, which can be empty.
- `default`: the position of the choice that is selected in the form. It is not
  used on pages until the paragraph is saved with it.

### yse_data_attribute

Sets an HTML attribute of the paragraph.

- `attribute`: the name of the attribute. Without it, the option name is used.
- `options`: each choice needs a `value`.
- `default`: the value or the position of a choice, or the text if there are no
  choices. If it could be both, it is a position. It is also used on pages, for
  paragraphs where nothing was chosen.
- `method`: see below.
- `format`: a `sprintf()` format for the value, such as `'%sms'`.
- `params`: turns the field into a number field. This is a list of `param` and
  `value` pairs with Form API properties, such as `#min`, `#max` and `#step`.
- `placeholder`: the placeholder of a text field.

The value 0 is not shown, unless it has a format such as `'%sms'`.

Methods:

- `set_attribute` (default): sets the attribute to the value.
- `set_boolean_true`: a checkbox that adds the attribute without a value, or
  leaves it out. Don't use a default: editors could not turn it off.
- `set_boolean_string`: radio buttons that set the attribute to `true` or
  `false`. `options` with the values `true` and `false` change their labels.
- `set_textentry`: a text field for several attributes, with one `name|value`
  pair per line. Lines that don't start with `data-` are ignored. Without
  `|value`, the attribute has no value.

### yse_inline_pair

Sets a CSS property or variable in the `style` attribute of the paragraph, and
keeps the others. If two options set the same property, the last one wins.

- `property`: the name of the property, or of a variable such as
  `--accent-color`. Without it, the option name becomes a variable:
  `highlight_color` becomes `--highlight-color`.
- `options`, `default`, `format`, `params`: as for `yse_data_attribute`.
- `fallback`: the fallback for values that are variables.

A value that starts with `--`, after `format` was used, is a variable:

| Value | Fallback | Result |
| --- | --- | --- |
| `blue` | any | `blue` |
| `--blue` | none | `var(--blue)` |
| `--blue` | `#00f` | `var(--blue, #00f)` |
| `--blue` | `--main` | `var(--blue, var(--main))` |

### yse_css_variable

An older plugin. Use `yse_inline_pair` with a variable as `property` for new
options. This one writes `--name: value;` to a separate `css_vars` attribute,
and the theme has to turn that into a style.

- `css_var`: the name of the variable, without dashes.
- `options`: each choice needs a `value`.
- `default`: as for `yse_css_class`.
- `format`: only used without `options`.
- `params`: as for `yse_data_attribute`.

## Example

```yaml
# Configuration files should be named
# [theme|module machine name].style_options.yml
# and placed in the root folder of the applicable theme/module. The same
# "options:" / "contexts:" shape can also be pasted into a paragraph
# type's "Style Options Local Settings" YAML field.

options:

  # yse_css_class: option entries use "class".
  spacing_group:
    plugin: yse_css_class
    label: 'Top Spacing'
    multiple: false
    options:
      -
        label: '- No Value -'
        class: ''
      -
        label: '- Nullify Value -'
        class: nullify
      -
        label: 'Small'
        class: global-spacing--small
      -
        label: 'Medium'
        class: global-spacing--medium
      -
        label: 'Large'
        class: global-spacing--large

  # yse_data_attribute (set_attribute): option entries use "value".
  animation_delay:
    plugin: yse_data_attribute
    label: 'Animation Delay'
    method: set_attribute
    attribute: 'data-animation-delay'
    format: '%sms'
    default: '0'
    options:
      -
        label: 'None'
        value: '0'
      -
        label: 'Short'
        value: '150'
      -
        label: 'Medium'
        value: '300'

  # yse_data_attribute (set_boolean_true): no options needed.
  lazy_load:
    plugin: yse_data_attribute
    label: 'Lazy Load Media'
    method: set_boolean_true
    attribute: 'data-lazy'

  # yse_data_attribute (set_textentry): free "data-*" key|value lines.
  custom_data_attributes:
    plugin: yse_data_attribute
    label: 'Custom Data Attributes'
    method: set_textentry
    placeholder: "data-tracking-id|hero-banner"

  # yse_inline_pair: plain CSS property.
  text_alignment:
    plugin: yse_inline_pair
    label: 'Text Alignment'
    property: 'text-align'
    default: 'left'
    options:
      -
        label: 'Left'
        value: 'left'
      -
        label: 'Center'
        value: 'center'
      -
        label: 'Right'
        value: 'right'

  # yse_inline_pair: aliasing to another CSS variable, with a fallback.
  accent_color:
    plugin: yse_inline_pair
    label: 'Accent Color'
    property: '--accent-color'
    format: '--color-%s'
    fallback: '#0098ce'
    default: 'blue'
    options:
      -
        label: 'Yale Blue'
        value: 'blue'
      -
        label: 'TFS Green'
        value: 'green'
      -
        label: 'Cream'
        value: 'cream'

# The "contexts" section defines which options should be available for
# specific contexts, i.e. specific Layout Plugins, Paragraph Types, etc.
contexts:
  layout:
    _defaults:
      options:
        spacing_group:
          layout: true
          regions: true
    layout_onecolumn:
      options:
        accent_color:
          layout: true
  paragraphs:
    _defaults:
      options:
        spacing_group: true
        text_alignment: true
    yse_bundle_hero_banner:
      _disable:
        - spacing_group
      options:
        animation_delay: true
        lazy_load: true
        custom_data_attributes: true
        accent_color: true
        text_alignment: true
```

With the core Help module installed, see also
`/admin/help/topic/yse_style_options_extras.local_settings`.

## Maintainers

- [slattery](https://github.com/slattery)
