# YSE Style Options Extras

Adding decorators and plugins to the `style_options` paragraph behavior module.

## Adding per-paragraph options in the paragraph edit form

This module decorates the `style_options` configuration discovery service
(`style_options.discovery`, decorated by `StyleOptionConfigurationDiscoveryDecorator`)
to add paragraph-type-level configuration storage on top of the normal
YAML file-based discovery process.  The primary reasons for creating this feature are admin-UI level control, and the ability for style_options configs to travel with config sync per paragraph type.

A `hook_paragraphs_behavior_info_alter()` implementation swaps the core
`style_options` behavior's class out for
`StyleOptionsExtrasBehavior`,
which extends the core `StyleOptionBehavior` and adds a YAML textarea
("Style Options Local Settings") to the paragraph type's behavior form.
Whatever is entered there is parsed and stored under a `settings` key on
the paragraph type's behavior configuration.

A `ParagraphTypeConfigBehaviorDiscovery` class then reads that `settings`
YAML back out of every paragraph type at discovery time and merges it in
alongside the normal file-based `*.style_options.yml` discovery (via
`YamlDiscoverableDecorator`), so paragraph-type-local config and
sitewide/theme-provided config are both available to the `style_options`
system.

**The local "Style Options Local Settings" YAML uses the exact same
`options:` / `contexts:` structure as a normal `*.style_options.yml`
file** — see [Example](#example) below. You can paste the same shape of
YAML into either place.

## Requirements

- `drupal/style_options: ^1.1`
- `drupal/yaml_editor: ^1.3`
- Drupal core `^9 || ^10`

## Config

The "Style Options Local Settings" textarea (added by
`StyleOptionsExtrasBehavior::buildConfigurationForm()`) is flagged with
`data-yaml-editor="true"` so the `drupal/yaml_editor` module can attach
its Ace-based syntax-highlighting editor to it. That module needs to be
installed for the field to render with editor support; without it, the
field still works, just as a plain textarea.

We set the `yaml_editor.source_editor` value to this CDN URL:
`https://cdnjs.cloudflare.com/ajax/libs/ace/1.4.5/ace.js`.
You can reset this at `/admin/config/development/yaml_editor`.

## Plugins

All plugins live under `src/Plugin/StyleOption/` and are discovered via
the `@StyleOption` annotation (plugin manager provided by the core
`style_options` module). Two of the four ship with an explicit
`weight = 1000` in their annotation (`yse_data_attribute`,
`yse_inline_pair`), which pushes them later in render order relative to
plugins with the default weight.

Every plugin reads two config keys the same way:

- `label` — used as the field title on the paragraph/layout configuration
  form.
- `default` — used as the fallback value when nothing has been entered.
  This is only applied if the `default` key is actually present in the
  YAML; if it's omitted, an empty value is used instead.

### yse_css_class

Behaves like a core `style_options` CSS class plugin, with one addition:
a `nullify` class value is rewritten to `nullify--<option_id>` in the
rendered output, so twig macros downstream can detect that a value was
deliberately "nullified" (as opposed to just left empty).

#### Config keywords

- `options` — a list of choices. **Each entry needs a `class` key** —
  that's the string appended to `#attributes['class']` when the option is
  selected. (An empty string or `nullify` are conventional sentinel
  values for "no value" / "nullify" choices — see the example.)
- `default` — as above.
- `multiple` — if present/truthy, renders the field as a multi-select and
  allows more than one class to be applied at once.
- `label` — as above.

If `options` is omitted entirely, the field becomes a free-entry text
field and whatever is typed is used as the class value directly.

### yse_data_attribute

Writes a value straight onto the paragraph's `#attributes` array as an
HTML attribute (as opposed to the `style` attribute — see
`yse_inline_pair` below).

#### Config keywords

- `options` — a list of choices. **Each entry needs a `value` key**, not
  `class` (this differs from `yse_css_class`). The form presents each
  entry's `label`; on save, the submitted index is used to look up
  `value` for the actual attribute value.
- `default` — as above.
- `method` — selects how the submitted value is turned into output. See
  [Methods](#methods) below. Defaults to `set_attribute` if omitted.
- `attribute` — the HTML attribute name to write to. Defaults to the
  option's machine name if omitted.
- `format` — if present, the resolved value is passed through `sprintf()`
  using this as the format string before being written out.
- `params` — a list of `{param, value}` pairs merged directly onto the
  Form API element as extra properties (e.g. `#min`, `#max`, `#step`).
  Supplying this turns the field into a number input. Useful for
  constraining free-entry numeric attributes.
- `placeholder` — placeholder text shown in the textarea. Only applies
  when the field is a plain textarea (i.e. `set_textentry`, or
  `set_attribute`/default with no `options`).
- `label` — as above.

#### Methods

- `set_attribute` (default) — assigns the resolved value to `attribute`.
  `format` is applied if present. If `options` is supplied, the field
  renders as a `<select>`; without `options`, it's a free-entry textarea.
- `set_boolean_true` — renders as a checkbox. If checked, the bare
  attribute is added with no value (`#attributes[$attribute] = TRUE`); if
  unchecked, nothing is written at all. No `options` list is needed or
  used.
- `set_boolean_string` — renders as True/False radio buttons and writes
  the literal string `"true"` or `"false"` into the attribute. If
  `options` is supplied, its entries' `label`s are used to relabel the
  True/False radios (matched by `value: true` / `value: false`).
- `set_textentry` — renders as a free-entry textarea for arbitrary
  key/value pairs, one pair per line, in the format `key|value`. Only
  lines that **literally start with `data-`** are picked up; anything
  else on a line is ignored. A line with no `|value` portion becomes a
  boolean-true attribute (present with no value) rather than being
  dropped.

### yse_inline_pair

Sets a key/value pair inline in the paragraph's `style` HTML attribute
(merging with, and able to override, any pairs already placed there by
another `yse_inline_pair` instance — later plugin instances win on key
collisions). Keys can be ordinary CSS properties or CSS custom properties
(variables, prefixed with `--`). Values can be literal CSS values or
themselves be CSS variable references, with or without a fallback.

#### Config keywords

- `options` — a list of choices. **Each entry needs a `value` key**, same
  as `yse_data_attribute`.
- `default` — as above.
- `property` — the CSS property name or CSS variable name to set. A
  variable is identified by two leading dashes, e.g. `--accent-color`.
  **If omitted**, it's auto-derived from the option's machine name via
  `Html::cleanCssIdentifier()` — e.g. an option named `highlight_color`
  becomes `--highlight-color`.
- `fallback` — the fallback value used inside `var()`, but **only when
  the resolved value itself turns out to start with `--`** (see below).
  Ignored otherwise.
- `format` — if present, the resolved option value is passed through
  `sprintf()` **before** the `--` check happens. This is how you turn a
  plain option value into a variable reference: e.g. `format:
  '--color-%s'` turns an option value of `blue` into `--color-blue`,
  which is then recognized as a variable reference and wrapped
  accordingly.
- `params` — same as `yse_data_attribute`: a list of `{param, value}`
  pairs merged onto the Form API element, turning the field into a
  number input.
- `label` — as above.

If the fully-resolved value starts with `--`, it's wrapped in `var()`:

- With no usable `fallback`: `property: var(--the-value)`
- With a `fallback` that is itself a variable (starts with `--`):
  `property: var(--the-value, var(--the-fallback))`
- With any other `fallback`: `property: var(--the-value, the-fallback)`

Otherwise, the resolved value is written as-is:
`property: the-value;`.

**`yse_inline_pair` effectively supersedes an earlier, legacy
`yse_css_variable` plugin** that's still present as `YseCssVariable.php`.
`yse_css_variable` writes a full `--name: value;` declaration into a
separate `#attributes['css_vars'][name]` array rather than into `style`,
which requires extra theme/template work to actually render. New
configuration should use `yse_inline_pair` with a `--`-prefixed
`property` instead, which covers the same use case and merges cleanly
into the standard `style` attribute alongside other inline pairs.

## Examples

```yaml
# Configuration files should be named [theme|module machine name].style_options.yml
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

## Paragraphs config 

Local YAML config entries will appear in Paragraphs config YAML under a `behavior_plugins.style_options.settings` key. The 'accent_color' example above would look like:

```yaml
# paragraphs.paragraphs_type.your_para_bundle.yml
# ...
behavior_plugins:
  style_options:
    enabled: true
    settings:
      accent_color:
        plugin: yse_inline_pair
        label: 'Accent Color'
        property: '--accent-color'
        format: '--color-%s'
        fallback: '#0098ce'
        default: blue
        options:
          -
            label: 'Yale Blue'
            value: blue
          -
            label: 'TFS Green'
            value: green
          -
            label: Cream
            value: cream
```
