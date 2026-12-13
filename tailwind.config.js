/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                hmsi: {
                    navy: '#183153',
                    'navy-dark': '#10223B',
                    blue: '#0F5499',
                    ice: '#C8DCE8',
                    gold: '#F5A623',
                },
            },
        },
    },
    plugins: [],
};
