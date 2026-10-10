import { Idiomorph } from 'idiomorph';

export function initHtmxIdiomorph() {
  if (typeof window === 'undefined') {
    return;
  }

  window.Idiomorph = Idiomorph;

  if (window.htmx && !window.htmx.defineExtension) {
    return;
  }

  if (window.htmx) {
    window.htmx.defineExtension('morph', {
      isInlineSwap: function (swapStyle) {
        return swapStyle === 'morph' || swapStyle === 'morph:outerHTML';
      },
      handleSwap: function (swapStyle, target, fragment, settleInfo) {
        if (swapStyle === 'morph' || swapStyle === 'morph:outerHTML' || swapStyle === 'outerMorph') {
          if (target && fragment) {
            return Idiomorph.morph(target, fragment, {
              morphStyle: 'outerHTML',
              callbacks: {
                beforeNodeMorphed: function (node, toNode) {
                  if (node && node.nodeType === 1 && node.hasAttribute('data-morph-ignore')) {
                    return false;
                  }
                  return true;
                }
              }
            });
          }
        } else if (swapStyle === 'morph:innerHTML' || swapStyle === 'innerMorph') {
          if (target && fragment) {
            return Idiomorph.morph(target, fragment, {
              morphStyle: 'innerHTML',
              callbacks: {
                beforeNodeMorphed: function (node, toNode) {
                  if (node && node.nodeType === 1 && node.hasAttribute('data-morph-ignore')) {
                    return false;
                  }
                  return true;
                }
              }
            });
          }
        }
        return false;
      }
    });
  }
}
