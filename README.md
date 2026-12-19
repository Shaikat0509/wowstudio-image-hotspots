# WOWStudio Image Hotspots

Image hotspots and product tours as **native Elementor V4 atomic elements**. You drag pins on the canvas, style the pin and the card in the V4 Style tab, and fill each card with any atomic element.

**[Live demo →](https://shariful.wowstudio.dev/image-hotspots-widget/)** The demo dashboard is a fictional product drawn for it.

![Image Hotspots: a dark analytics dashboard with numbered pins and an open tour card](.github/screenshot.jpg)

## Why this exists

Elementor's V4 (atomic) editor doesn't have a public developer API yet. This plugin is a working reference for building custom atomic elements against Elementor 4.4.3: nested elements, Twig templates, atomic controls, base styles, style states, front-end handlers and editor-canvas interactions. It is built only from mechanisms that Elementor's own V4 elements use.

## Features

**In the editor**
- **Drag a pin** on the canvas to move its hotspot. Live coordinates show while you drag. The move is saved with Elementor's `document/elements/settings` command, so undo and redo work.
- **Double-click the image** to add a hotspot where you clicked.
- A hotspot's card opens on the canvas while the hotspot, its pin or anything inside its card is selected. You can also keep every card open while editing.
- Set a different position for phones. On the mobile preview, dragging saves to the phone position.

**Styling**
- The **Pin** and the **Card** are atomic elements, so each gets the full V4 Style tab: layout, spacing, size, typography, background, border and effects, per breakpoint and state.
- The pin has a **Selected** state for styling the open pin, the same mechanism as Elementor's own Tabs.
- Cards accept **any atomic element**: heading, paragraph, image, button and so on.
- Defaults are either base styles or zero-specificity `:where()` rules, so anything set in the Style tab wins.

**Behaviour**
- Open on click or hover. Keyboard and touch always work.
- Pins are numbered automatically, or show "+" when numbering is off. A pin can also have its own short text.
- Optional pulse animation.
- A step-by-step **tour** with Back / Next / Done and "Step 2 of 5".
- Cards are placed automatically on the side with the most room and nudged to stay inside the image. You can also fix the side per hotspot.
- On phones, cards open as a **bottom sheet** or as a popover.
- A card can be set to open on page load.

**Accessibility**
- Pins are real `<button>`s with `aria-expanded` and `aria-controls`. Each has an accessible name: a custom label, the card's heading, or "Hotspot N".
- Cards are named, non-modal dialogs with a close button.
- Keyboard activation moves focus into the card. **Escape** closes it and returns focus to the pin.
- Clicking outside closes the open card.
- Respects `prefers-reduced-motion`.

## Requirements

- WordPress 6.5+
- PHP 7.4+
- Elementor **4.0+** with the **Editor V4** (atomic) experience activated: *Elementor → Settings → Editor V4*. Built and tested against **4.4.3**.

If those aren't met, the plugin registers nothing and shows an admin notice.

> **Heads-up:** Elementor describes its V4 developer surface as still under development. A future Elementor release may need small updates here.

## Installation

Download the repository as a zip, then go to *Plugins → Add New → Upload Plugin*, or clone it into `wp-content/plugins/`. There is no build step.

In the Elementor editor (V4), search the elements panel for **Image Hotspots**.

## Structure

```
wowstudio-hotspots.php        Bootstrap: requirement checks, element registration, assets
includes/
  class-hotspots.php          wow-hotspots      root: image, behaviour settings, default hotspots
  class-hotspot.php           wow-hotspot       x/y (+ phone x/y), label, card side, open on load
  class-hotspot-pin.php       wow-hotspot-pin   <button>, Selected style state
  class-hotspot-card.php      wow-hotspot-card  dialog container for any element
templates/*.html.twig         One template per element, rendered by PHP and by the editor canvas
assets/
  hotspots.js                 Front-end behaviour (registered through Elementor's atomic handlers)
  hotspots.css                Layout, placement, sheet, pulse
  hotspots-editor.js/.css     Canvas only: drag to move, double-click to add, open-on-select
```

### Notes from building it

- **Nested elements, not a repeater.** The atomic repeater needs a custom React control for each item's fields. Composing child elements avoids that, and it gives the pin and the card a Style tab each. This is how Elementor's own Tabs and Accordion are built.
- **Children placeholder.** The editor canvas only finds `<!-- elementor-children-placeholder -->` when it is a *direct child* of the template's root element.
- **Positions are settings, not styles.** Atomic settings are not per-breakpoint, so each hotspot has an explicit phone position.
- **`.e-con` defaults.** Every atomic element gets container padding and sizing, so the base styles reset what matters, and structural CSS uses two-class selectors.
- **Front-end JS.** Atomic elements don't fire `frontend/element_ready`. The handler registers through `window.registerElementorElement` and reacts to child re-renders with `listenToChildren`.
- **Leaf-like containers.** A nesting element without children gets the editor's 120px empty drop zone. The pin hides it, and the pin's allowed child types match nothing, so nothing can be dropped into it.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

Built by [Shariful Islam Shaikat](https://shariful.wowstudio.dev/) · [WOWStudio](https://wowstudio.dev/)
