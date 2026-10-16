import { describe, it, expect } from 'vitest'
import fs from 'node:fs'
import path from 'node:path'

function readResolvedCss(filePath) {
  const content = fs.readFileSync(filePath, 'utf8')
  const dir = path.dirname(filePath)
  return content.replace(/@import\s+(?:url\(['"]?([^'")]+)['"]?\)|['"]([^'"]+)['"]);?/g, (match, url1, url2) => {
    const target = url1 || url2
    const importPath = path.resolve(dir, target)
    if (fs.existsSync(importPath)) {
      return readResolvedCss(importPath)
    }
    return ''
  })
}

describe('Category Search and Messages UI Specs', () => {
  it('hides native webkit search cancel button in search.css and categories.css', () => {
    const searchCssPath = path.resolve(__dirname, '../../themes/default/assets/css/forum/search.css')
    const categoriesCssPath = path.resolve(__dirname, '../../themes/default/assets/css/forum/categories.css')

    const searchCss = readResolvedCss(searchCssPath)
    const categoriesCss = readResolvedCss(categoriesCssPath)

    expect(searchCss).toContain('::-webkit-search-cancel-button')
    expect(searchCss).toContain('display: none')
    expect(searchCss).toContain('-webkit-appearance: none')

    expect(categoriesCss).toContain('::-webkit-search-cancel-button')
    expect(categoriesCss).toContain('display: none')
    expect(categoriesCss).toContain('-webkit-appearance: none')
  })

  it('verifies messages.css includes header icon card and grid centered empty state icon', () => {
    const messagesCssPath = path.resolve(__dirname, '../../themes/default/assets/css/pages/messages.css')
    const messagesCss = readResolvedCss(messagesCssPath)

    expect(messagesCss).toContain('.dm-sidebar-title-icon-card')
    expect(messagesCss).toContain('var(--color-primary-subtle)')

    expect(messagesCss).toContain('.dm-empty-icon-wrapper')
    expect(messagesCss).toContain('display: grid')
    expect(messagesCss).toContain('place-items: center')

    expect(messagesCss).toContain('overflow-wrap: anywhere')
    expect(messagesCss).toContain('min-width: 0')
  })

  it('verifies messages index template markup contains icon card and empty icon wrapper', () => {
    const messagesTplPath = path.resolve(__dirname, '../../themes/default/messages/index.twig')
    const sidebarPartPath = path.resolve(__dirname, '../../themes/default/messages/partials/sidebar.twig')
    const chatAreaPartPath = path.resolve(__dirname, '../../themes/default/messages/partials/chat-area.twig')
    let messagesTpl = fs.readFileSync(messagesTplPath, 'utf8')
    if (fs.existsSync(sidebarPartPath)) {
      messagesTpl += fs.readFileSync(sidebarPartPath, 'utf8')
    }
    if (fs.existsSync(chatAreaPartPath)) {
      messagesTpl += fs.readFileSync(chatAreaPartPath, 'utf8')
    }

    expect(messagesTpl).toContain('class="dm-sidebar-title-icon-card"')
    expect(messagesTpl).toContain('class="dm-empty-icon-wrapper"')
    expect(messagesTpl).toContain('class="dm-empty-icon dm-empty-icon--sm"')
  })
})
