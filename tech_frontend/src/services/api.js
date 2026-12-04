import axios from "axios";


// ==========================================
// API CONFIGURATION
// ==========================================

const API_URL = (
    import.meta.env.VITE_API_URL ||
    "http://localhost:8000/api"
).trim().replace(/\/+$/, "");


const BACKEND_URL = (
    import.meta.env.VITE_BACKEND_URL ||
    API_URL.replace(/\/api$/i, "")
).trim().replace(/\/+$/, "");


// ==========================================
// AXIOS INSTANCE
// ==========================================

const api = axios.create({

    baseURL: API_URL,

    withCredentials: true,

    headers: {
        "Content-Type": "application/json",
    },

});


// ==========================================
// COMMON API REQUEST
// ==========================================

export async function apiRequest(
    endpoint,
    options = {}
) {

    const url =
        `${API_URL}/${endpoint.replace(/^\/+/, "")}`;

    const headers = new Headers(options.headers);

    headers.set("Accept", "application/json");

    if (
        options.body &&
        !(options.body instanceof FormData) &&
        !headers.has("Content-Type")
    ) {

        headers.set(
            "Content-Type",
            "application/json"
        );

    }

    const response = await fetch(url, {

        ...options,

        headers,

        cache: options.cache || "no-store",

    });


    const responseText = await response.text();

    let result;

    try {

        result = JSON.parse(responseText);

    } catch {

        throw new Error(
            "Invalid response from the PHP backend."
        );

    }


    if (
        !response.ok ||
        result?.success === false
    ) {

        throw new Error(
            result?.message ||
            result?.error ||
            `Request failed (${response.status})`
        );

    }


    if (
        result &&
        Object.prototype.hasOwnProperty.call(
            result,
            "data"
        )
    ) {

        return result.data;

    }

    return result;

}


// ==========================================
// GET REQUEST
// ==========================================

export function getApi(endpoint, options = {}) {

    return apiRequest(endpoint, {

        ...options,

        method: "GET",

    });

}


// ==========================================
// POST REQUEST
// ==========================================

export function postApi(endpoint, data) {

    return apiRequest(endpoint, {

        method: "POST",

        body: data instanceof FormData
            ? data
            : JSON.stringify(data),

    });

}


// ==========================================
// IMAGE URL HANDLER
// ==========================================

export function getImageUrl(
    image,
    fallback = ""
) {

    if (
        typeof image !== "string" ||
        !image.trim()
    ) {

        return fallback;

    }


    const path = image.trim();


    // ======================================
    // COMPLETE EXTERNAL IMAGE URL
    // ======================================

    if (/^https?:\/\//i.test(path)) {

        return path;

    }


    // ======================================
    // PREVENT UNSUPPORTED URL SCHEMES
    // ======================================

    if (
        path.startsWith("//") ||
        path.includes("\\") ||
        /^[a-z][a-z0-9+.-]*:/i.test(path)
    ) {

        return fallback;

    }


    // ======================================
    // NORMALIZE IMAGE PATH
    // ======================================

    const cleanPath = path.replace(/^\/+/, "");


    // ======================================
    // IMAGES UPLOADED THROUGH PHP ADMIN
    // ======================================

    if (cleanPath.startsWith("uploads/")) {

        return `${BACKEND_URL}/${cleanPath}`;

    }


    // ======================================
    // EXISTING REACT PUBLIC IMAGES
    // ======================================

    if (cleanPath.startsWith("images/")) {

        return `/${cleanPath}`;

    }


    // ======================================
    // OTHER BACKEND IMAGES
    // ======================================

    return `${BACKEND_URL}/${cleanPath}`;

}


// ==========================================
// WEBSITE APIs
// ==========================================

export const websiteApi = {

    getHome: () =>
        getApi("home.php"),

    getWebsite: () =>
        getApi("website.php"),

    getNavigation: () =>
        getApi("navigation.php"),

    getHero: () =>
        getApi("hero.php"),

    getServiceBenefits: () =>
        getApi("service_benefits.php"),

    getServices: () =>
        getApi("services.php"),

    getProducts: () =>
        getApi("products.php"),

    getAbout: () =>
        getApi("about.php"),

    getFeatured: () =>
        getApi("featured.php"),

    getSolutions: () =>
        getApi("solutions.php"),

    getWhyChooseUs: () =>
        getApi("why_choose.php"),

    getPromotion: () =>
        getApi("promotion.php"),

    getContact: () =>
        getApi("contact.php"),

    getReviews: () =>
        getApi("reviews.php"),

    getFooter: () =>
        getApi("footer.php"),

};


// ==========================================
// EXPORTS
// ==========================================

export {
    API_URL,
    BACKEND_URL,
};

export default api;