import { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 40 40"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            <circle
                cx="20"
                cy="20"
                r="17"
                fill="#FFC93C"
                stroke="#1D1A2F"
                strokeWidth="2.5"
            />
            <ellipse cx="14.5" cy="15.5" rx="2.1" ry="3" fill="#1D1A2F" />
            <ellipse cx="25.5" cy="15.5" rx="2.1" ry="3" fill="#1D1A2F" />
            <path
                d="M10.5 22.5c2.2 5.6 8.6 8.4 14.3 5.2 2.1-1.2 3.7-3 4.7-5.4M27.6 20.4l2.2 1.9-.4 2.8"
                fill="none"
                stroke="#1D1A2F"
                strokeWidth="2.6"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
        </svg>
    );
}
