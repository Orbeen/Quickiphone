// Editor side of the Quickiphone blocks: each shows its real server output (ServerSideRender) and its settings
// (text / number attributes from window.QI_BLOCKS) in the sidebar. Nothing is saved in the post but the attributes.
(function (wp) {
  var el = wp.element.createElement, SSR = wp.serverSideRender, be = wp.blockEditor, c = wp.components;
  (window.QI_BLOCKS || []).forEach(function (b) {
    wp.blocks.registerBlockType(b.name, {
      edit: function (p) {
        var fields = Object.keys(b.attributes).map(function (k) {
          var num = b.attributes[k].type === 'number';
          return el(num ? c.RangeControl : c.TextControl, {
            key: k, label: k.charAt(0).toUpperCase() + k.slice(1), value: p.attributes[k], min: 1, max: 12, __nextHasNoMarginBottom: true,
            onChange: function (v) { var o = {}; o[k] = v; p.setAttributes(o); }
          });
        });
        return el('div', be.useBlockProps(),
          fields.length ? el(be.InspectorControls, null, el(c.PanelBody, { title: 'Settings' }, fields)) : null,
          el(c.Disabled, null, el(SSR, { block: b.name, attributes: p.attributes })));
      },
      save: function () { return null; }
    });
  });
})(window.wp);
