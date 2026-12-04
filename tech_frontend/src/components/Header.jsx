
import { useState, useEffect } from "react";

import {
    Phone,
    Mail,
    Clock,
    MapPin,
    Menu,
    X,
    ArrowUpRight,
    Monitor,
} from "lucide-react";

import useApi from "../hooks/useApi";

import { getImageUrl } from "../services/api";

import "../styles/header.css";


// ==========================================
// DEFAULT HEADER CONTENT
// ==========================================

const defaultHeaderData = {

    companyName: "TECH SOLUTIONS",

    tagline: "Computer & Technology",

    logo: "/images/logo.png",

    phone: "",

    email: "",

    location: "",

    workingHours: "",

    buttonText: "Get a Quote",

    buttonLink: "#contact",

    navigation: [
        {
            id: 1,
            title: "Home",
            link: "#home",
        },
        {
            id: 2,
            title: "About Us",
            link: "#about",
        },
        {
            id: 3,
            title: "Products",
            link: "#products",
        },
        {
            id: 4,
            title: "Services",
            link: "#services",
        },
        {
            id: 5,
            title: "Contact Us",
            link: "#contact",
        },
    ],

};


// ==========================================
// HEADER COMPONENT
// ==========================================

export default function Header() {

    const [menuOpen, setMenuOpen] = useState(false);

    const [activeLink, setActiveLink] = useState("#home");

    const [logoError, setLogoError] = useState(false);


    // ======================================
    // LOAD BACKEND DATA
    // ======================================

    const {
        data: websiteData,
        error: websiteError,
    } = useApi("website.php");


    const {
        data: navigationData,
        error: navigationError,
    } = useApi("navigation.php");


    const {
        data: contactData,
        error: contactError,
    } = useApi("contact.php");


    // ======================================
    // NORMALIZE WEBSITE DATA
    // ======================================

    const website = Array.isArray(websiteData)

        ? websiteData[0] || {}

        : websiteData?.settings ||
          websiteData?.website ||
          websiteData || {};


    const contact = Array.isArray(contactData)

        ? contactData[0] || {}

        : contactData?.section ||
          contactData?.settings ||
          contactData?.contact ||
          contactData || {};


    // ======================================
    // NORMALIZE NAVIGATION DATA
    // ======================================

    const navigationItems = Array.isArray(navigationData)

        ? navigationData

        : navigationData?.links ||
          navigationData?.navigation ||
          navigationData?.items ||
          null;


    const navigation = Array.isArray(navigationItems)

        ? navigationItems

            .filter(
                item => Number(item.is_active ?? 1) === 1
            )

            .sort(
                (a, b) =>
                    Number(a.display_order ?? 0) -
                    Number(b.display_order ?? 0)
            )

            .map(item => ({

                id: item.id,

                title: item.label || item.title,

                link: item.link,

            }))

        : defaultHeaderData.navigation;


    // ======================================
    // DYNAMIC HEADER CONTENT
    // ======================================

    const headerData = {

        companyName:
            website.company_name ??
            defaultHeaderData.companyName,

        tagline:
            website.tagline ??
            defaultHeaderData.tagline,

        logo: getImageUrl(
            website.logo,
            defaultHeaderData.logo
        ),

        phone:
            website.phone ??
            contact.phone ??
            defaultHeaderData.phone,

        email:
            website.email ??
            contact.email ??
            defaultHeaderData.email,

        location:
            website.address ??
            contact.address ??
            defaultHeaderData.location,

        workingHours:
            contact.working_hours ??
            defaultHeaderData.workingHours,

        buttonText:
            website.header_button_text ??
            defaultHeaderData.buttonText,

        buttonLink:
            website.header_button_link ??
            defaultHeaderData.buttonLink,

        navigation,

    };


    // ======================================
    // PHONE LINK
    // ======================================

    const phoneLink = String(headerData.phone || "")
        .replace(/[\s().-]/g, "");


    // ======================================
    // RESET LOGO ERROR WHEN LOGO CHANGES
    // ======================================

    useEffect(() => {

        setLogoError(false);

    }, [headerData.logo]);


    // ======================================
    // UPDATE BROWSER TITLE
    // ======================================

    useEffect(() => {

        if (website.meta_title) {

            document.title = website.meta_title;

        } else if (website.company_name) {

            document.title = website.company_name;

        }

    }, [
        website.meta_title,
        website.company_name,
    ]);


    // ======================================
    // UPDATE META DESCRIPTION
    // ======================================

    useEffect(() => {

        if (website.meta_description == null) {
            return;
        }

        let metaDescription = document.querySelector(
            'meta[name="description"]'
        );

        if (!metaDescription) {

            metaDescription =
                document.createElement("meta");

            metaDescription.name = "description";

            document.head.appendChild(
                metaDescription
            );

        }

        metaDescription.content =
            website.meta_description;

    }, [website.meta_description]);


    // ======================================
    // UPDATE FAVICON
    // ======================================

    useEffect(() => {

        if (!website.favicon) {
            return;
        }

        let favicon = document.querySelector(
            'link[rel="icon"]'
        );

        if (!favicon) {

            favicon =
                document.createElement("link");

            favicon.rel = "icon";

            document.head.appendChild(favicon);

        }

        favicon.href = getImageUrl(
            website.favicon
        );

    }, [website.favicon]);


    // ======================================
    // API ERROR HANDLING
    // ======================================

    useEffect(() => {

        if (websiteError) {

            console.error(
                "Website settings API:",
                websiteError
            );

        }

        if (navigationError) {

            console.error(
                "Navigation API:",
                navigationError
            );

        }

        if (contactError) {

            console.error(
                "Contact API:",
                contactError
            );

        }

    }, [
        websiteError,
        navigationError,
        contactError,
    ]);


    // ======================================
    // HANDLE NAVIGATION
    // ======================================

    const handleNavigation = (link) => {

        setActiveLink(link);

        setMenuOpen(false);

    };


    // ======================================
    // CLOSE MOBILE MENU WITH ESCAPE
    // ======================================

    useEffect(() => {

        const handleKeyDown = (event) => {

            if (event.key === "Escape") {

                setMenuOpen(false);

            }

        };

        document.addEventListener(
            "keydown",
            handleKeyDown
        );

        return () => {

            document.removeEventListener(
                "keydown",
                handleKeyDown
            );

        };

    }, []);


    // ======================================
    // HEADER DESIGN
    // ======================================

    return (

        <header className="site-header">

            {/* Top Header */}

            <div className="top-header">

                <div className="container top-header-inner">

                    <div className="top-header-left">

                        {headerData.location && (

                            <span className="top-header-item">

                                <MapPin size={13} />

                                {headerData.location}

                            </span>

                        )}

                        {headerData.workingHours && (

                            <span className="top-header-item">

                                <Clock size={13} />

                                {headerData.workingHours}

                            </span>

                        )}

                    </div>


                    <div className="top-header-right">

                        {headerData.phone && (

                            <a
                                href={`tel:${phoneLink}`}
                                className="top-header-item"
                            >

                                <Phone size={13} />

                                {headerData.phone}

                            </a>

                        )}

                        {headerData.email && (

                            <a
                                href={`mailto:${headerData.email}`}
                                className="top-header-item"
                            >

                                <Mail size={13} />

                                {headerData.email}

                            </a>

                        )}

                    </div>

                </div>

            </div>


            {/* Main Navigation */}

            <div className="main-header">

                <div className="container navbar">


                    {/* Company Logo */}

                    <a
                        href="#home"
                        className="brand-logo"
                        onClick={() =>
                            handleNavigation("#home")
                        }
                    >

                        {!logoError && headerData.logo ? (

                            <img
                                src={headerData.logo}
                                alt={headerData.companyName}
                                onError={() =>
                                    setLogoError(true)
                                }
                            />

                        ) : (

                            <div className="fallback-logo">

                                <div className="logo-icon">

                                    <Monitor size={28} />

                                </div>

                                <div className="logo-text">

                                    <h2>
                                        {headerData.companyName}
                                    </h2>

                                    <span>
                                        {headerData.tagline}
                                    </span>

                                </div>

                            </div>

                        )}

                    </a>


                    {/* Desktop Navigation */}

                    <nav
                        id="main-navigation"
                        className={
                            menuOpen
                                ? "navigation-menu active"
                                : "navigation-menu"
                        }
                        aria-label="Main navigation"
                    >

                        {headerData.navigation.map((item) => (

                            <a
                                key={item.id}
                                href={item.link}
                                className={
                                    activeLink === item.link
                                        ? "nav-link active"
                                        : "nav-link"
                                }
                                onClick={() =>
                                    handleNavigation(item.link)
                                }
                            >

                                {item.title}

                            </a>

                        ))}


                        {/* Mobile Enquiry Button */}

                        {headerData.buttonText &&
                         headerData.buttonLink && (

                            <a
                                href={headerData.buttonLink}
                                className="primary-btn mobile-quote-btn"
                                onClick={() =>
                                    handleNavigation(
                                        headerData.buttonLink
                                    )
                                }
                            >

                                {headerData.buttonText}

                                <ArrowUpRight size={16} />

                            </a>

                        )}

                    </nav>


                    {/* Desktop Enquiry Button */}

                    <div className="header-actions">

                        {headerData.buttonText &&
                         headerData.buttonLink && (

                            <a
                                href={headerData.buttonLink}
                                className="header-quote-btn"
                                onClick={() =>
                                    handleNavigation(
                                        headerData.buttonLink
                                    )
                                }
                            >

                                {headerData.buttonText}

                                <ArrowUpRight size={16} />

                            </a>

                        )}


                        {/* Mobile Menu Toggle */}

                        <button
                            type="button"
                            className="mobile-menu-btn"
                            onClick={() =>
                                setMenuOpen(previous => !previous)
                            }
                            aria-label={
                                menuOpen
                                    ? "Close navigation"
                                    : "Open navigation"
                            }
                            aria-expanded={menuOpen}
                            aria-controls="main-navigation"
                        >

                            {menuOpen ? (

                                <X size={26} />

                            ) : (

                                <Menu size={26} />

                            )}

                        </button>

                    </div>

                </div>

            </div>

        </header>

    );

}
