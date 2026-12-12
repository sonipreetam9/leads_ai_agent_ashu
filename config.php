<?php
// ====== YAHAN APNI DETAILS BHARO ======
const DASHBOARD_PASSWORD = 'change-me-123';          // login password (zaroor badlo)

// --- AI pitch ke liye (FREE key: https://aistudio.google.com/apikey) ---
const GEMINI_API_KEY = 'AQ.Ab8RN6IXthqcMi7g0y1UB3P1Ny6uYbfbOHmvMRHPfaqAw9139Q';
const GEMINI_MODEL   = 'gemini-3.8-flash';           // model band ho jaye to AI Studio mein naya naam dekho

// --- DATA KAHAN SE AAYEGA ---
// Option 1 (BEHTAR data): Google Places API key. Google Cloud mein "Places API (New)" enable karo.
//   Billing card lagta hai, par free monthly quota milta hai (limit khud check kar lena).
// Option 2 (BILKUL FREE, bina key): khaali chhod do -> OpenStreetMap use hoga.
//   Dhyan: OSM mein India ke chhote clinics/schools aksar kam hote hain.
const GOOGLE_PLACES_API_KEY = 'AIzaSyDGr1TIyHOPvOdbyLw8ILQwGhuVbF03bgg';

// --- KIS SHEHAR KA DATA ---
const CITY_NAME   = 'Sirsa, Haryana';
const CITY_LAT    = 29.5349;
const CITY_LNG    = 75.0286;
const RADIUS_M    = 12000;      // shehar ke center se kitni door tak (meter)

// Sirf bina-website wale rakhne hain? (true = haan)
const ONLY_NO_WEBSITE = true;

// Pitch mein ye details use hongi
const MY_NAME     = 'Aapka Naam';
const MY_COMPANY  = 'Aapki Company Ka Naam';
const MY_SERVICES = 'website banana, online appointment booking system, hospital/school management software, Google Maps listing aur SEO';
const MY_PHONE    = '98XXXXXXXX';
const MY_CITY     = 'Sirsa';

const STATUSES = ['new', 'called', 'whatsapp_sent', 'interested', 'meeting_fixed', 'not_interested', 'won'];

// Ye links "asli website" nahi maane jaate (sirf social/directory page)
const WEAK_DOMAINS = [
    'facebook.com',
    'fb.com',
    'instagram.com',
    'justdial.com',
    'sulekha.com',
    'indiamart.com',
    'wa.me',
    'linktr.ee',
    'business.site',
    'youtube.com',
    'practo.com',
    'twitter.com',
    'x.com'
];

// Advanced (aam taur pe mat badlo)
const PLACES_URL   = 'https://places.googleapis.com/v1/places:searchText';
const OVERPASS_URLS = ['https://overpass-api.de/api/interpreter', 'https://overpass.kumi.systems/api/interpreter'];
