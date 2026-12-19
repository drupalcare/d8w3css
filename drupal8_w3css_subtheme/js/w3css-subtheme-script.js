/**
 * @file
 * This file is to add any custom js for the drupal8 w3css sub-theme.
 *
 * @param {Object} Drupal
 *   The Drupal global object.
 * @param {Function} once
 *   Core's once() helper, so each element is set up one time.
 */

(function initSubtheme(Drupal, once) {
  Drupal.behaviors.d8w3cssSubthemeBehavior = {
    // Add attach: function (context) { ... } here, using once() for anything
    // that must run only one time per element.
  };
})(Drupal, once);
