globalThis.tailwind = globalThis.tailwind || {}
globalThis.tailwind.config = {
    darkMode: 'class',
    theme: {
        extend: {
            fontFamily: { outfit: ['Outfit', 'sans-serif'] },
            colors: {
                brand: {
                    DEFAULT: '#eb1536',
                    hover: '#be123c',
                    50: '#fff1f2',
                    100: '#ffe4e6',
                    500: '#f43f5e',
                    600: '#eb1536',
                    700: '#be123c',
                    800: '#9f1239',
                    900: '#881337'
                },
                dark: {
                    bg: '#040507',
                    surface: '#0a0b0e',
                    elevated: '#0f1116',
                    border: 'rgba(255, 255, 255, 0.10)',
                    hover: '#13151c',
                    text: '#f8fafc',
                    muted: '#94a3b8'
                }
            },
            borderColor: {
                DEFAULT: 'rgba(255, 255, 255, 0.10)'
            }
        }
    }
}
