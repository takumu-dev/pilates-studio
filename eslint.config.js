import js from '@eslint/js';
import prettier from 'eslint-config-prettier/flat';
import vue from 'eslint-plugin-vue';
import { defineConfig, globalIgnores } from 'eslint/config';
import ts from 'typescript-eslint';

export default defineConfig(
    globalIgnores([
        'bootstrap/ssr/',
        'public/',
        'vendor/',
        // Generated files: the routes, and the components of shadcn-vue.
        'resources/js/actions/',
        'resources/js/routes/',
        'resources/js/wayfinder/',
        'resources/js/components/ui/',
    ]),
    js.configs.recommended,
    ts.configs.strictTypeChecked,
    ts.configs.stylisticTypeChecked,
    vue.configs['flat/recommended'],
    {
        // A comment in the code cannot turn a rule off. An exception goes here, with its reason.
        linterOptions: { noInlineConfig: true },
        languageOptions: {
            parserOptions: {
                parser: ts.parser,
                extraFileExtensions: ['.vue'],
                projectService: true,
                tsconfigRootDir: import.meta.dirname,
            },
        },
        rules: {
            // The compiler of TypeScript finds unknown names.
            'no-undef': 'off',
            '@typescript-eslint/consistent-type-definitions': ['error', 'type'],
            '@typescript-eslint/consistent-type-imports': 'error',
            '@typescript-eslint/restrict-template-expressions': [
                'error',
                { allowNumber: true },
            ],
            // Each text for the user is in the language files, and a page gets it with t().
            'vue/no-bare-strings-in-template': [
                'error',
                {
                    allowlist: ['–', ',', 'email@example.com'],
                    attributes: {
                        '/.+/': [
                            'alt',
                            'aria-description',
                            'aria-label',
                            'aria-roledescription',
                            'description',
                            'label',
                            'placeholder',
                            'title',
                        ],
                    },
                },
            ],
            // An optional prop without a default value is undefined, and its type says so.
            'vue/require-default-prop': 'off',
            // Names such as Dashboard and Welcome are pages, not elements.
            'vue/multi-word-component-names': 'off',
        },
    },
    {
        // ESLint cannot read the types that one component imports from another component.
        // The type check with vue-tsc reads them.
        files: ['**/*.vue'],
        rules: {
            '@typescript-eslint/no-redundant-type-constituents': 'off',
            '@typescript-eslint/no-unsafe-argument': 'off',
            '@typescript-eslint/no-unsafe-assignment': 'off',
            '@typescript-eslint/no-unsafe-call': 'off',
            '@typescript-eslint/no-unsafe-member-access': 'off',
            '@typescript-eslint/no-unsafe-return': 'off',
        },
    },
    {
        // The server makes the image of the QR code. It has no text from a user.
        files: ['resources/js/pages/people/TwoFactorSetup.vue'],
        rules: { 'vue/no-v-html': 'off' },
    },
    {
        // Only an interface can extend the types of a package.
        files: ['**/*.d.ts'],
        rules: { '@typescript-eslint/consistent-type-definitions': 'off' },
    },
    { files: ['**/*.js'], extends: [ts.configs.disableTypeChecked] },
    prettier,
);
