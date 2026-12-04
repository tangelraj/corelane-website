
import { useState, useEffect } from "react";

import useApi from "../hooks/useApi";

import { getImageUrl } from "../services/api";

import "../styles/footer.css";


// ==========================================
// DEFAULT VALUES
// ==========================================

const DEFAULT_LOGO = "/images/logo.png";

const DEFAULT_BACKGROUND = "#18081f";


// ==========================================
// VALIDATE BACKGROUND COLOR
// ==========================================

function validColor(color) {

    return /^#[0-9a-fA-F]{6}$/.test(color || "")

        ? color

        : DEFAULT_BACKGROUND;

}


// ==========================================
// VALIDATE NAVIGATION LINK
// ==========================================

function safeLink(value) {

    if (typeof value !== "string") {

        return "";

    }

    const link = value.trim();

    if (
        !link ||
        /[\u0000-\u0020\u007f\\]/.test(link)
    ) {

        return "";

    }

    if (link.startsWith("#")) {

        return link;

    }

    if (
        link.startsWith("/") &&
        !link.startsWith("//")
    ) {

        return link;

    }

    try {

        const url = new URL(link);

        if (
            url.protocol === "https:" ||
            url.protocol === "http:"
        ) {

            return url.href;

        }

    } catch {

        return "";

    }

    return "";

}


// ==========================================
// GENERATE PHONE LINK
// ==========================================

function getPhoneLink(phone, customLink) {

    const value = String(phone || "").trim();

    const custom = String(customLink || "").trim();

    if (/^tel:\+?\d{7,15}$/i.test(custom)) {

        const digits = custom.replace(/\D/g, "");

        if (!/^0+$/.test(digits)) {

            return custom;

        }

    }

    const cleaned = value.replace(
        /[\s()-]/g,
        ""
    );

    if (
        /^\+?\d{7,15}$/.test(cleaned) &&
        !/^0+$/.test(cleaned.replace(/\D/g, ""))
    ) {

        return `tel:${cleaned}`;

    }

    return "";

}


// ==========================================
// GENERATE EMAIL LINK
// ==========================================

function getEmailLink(email, customLink) {

    const value = String(email || "").trim();

    const custom = String(customLink || "").trim();

    const emailPattern =
        /^[^\s@?&#%]+@[^\s@?&#%]+\.[^\s@?&#%]+$/;

    if (custom.toLowerCase().startsWith("mailto:")) {

        const address = custom.slice(7);

        if (emailPattern.test(address)) {

            return `mailto:${address}`;

        }

    }

    if (emailPattern.test(value)) {

        return `mailto:${value}`;

    }

    return "";

}


// ==========================================
// FOOTER COMPONENT
// ==========================================

export default function Footer() {


    // ======================================
    // FETCH FOOTER API
    // ======================================

    const {

        data,

        loading,

        error,

    } = useApi("footer.php");


    // ======================================
    // FOOTER SETTINGS
    // ======================================

    const settings = data?.settings ?? null;


    // ======================================
    // FOOTER LOGO
    // ======================================

    const logoUrl = getImageUrl(

        settings?.logo,

        DEFAULT_LOGO

    );

    const [logoError, setLogoError] =
        useState(false);

    const [fallbackError, setFallbackError] =
        useState(false);


    useEffect(() => {

        setLogoError(false);

        setFallbackError(false);

    }, [logoUrl]);


    // ======================================
    // API ERROR HANDLING
    // ======================================

    useEffect(() => {

        if (error) {

            console.error("Footer API:", error);

        }

    }, [error]);


    // ======================================
    // FOOTER NAVIGATION LINKS
    // ======================================

    const links = Array.isArray(data?.links)

        ? data.links

            .filter((item) =>

                Number(item.is_active ?? 1) === 1 &&

                item.label &&

                safeLink(item.link)

            )

            .sort((a, b) =>

                Number(a.column_number || 1) -
                Number(b.column_number || 1) ||

                Number(a.display_order || 0) -
                Number(b.display_order || 0) ||

                Number(a.id) - Number(b.id)

            )

        : [];


    // ======================================
    // FIRST NAVIGATION COLUMN
    // ======================================

    const navigationOne = links.filter(

        (item) =>
            Number(item.column_number ?? 1) === 1

    );


    // ======================================
    // SECOND NAVIGATION COLUMN
    // ======================================

    const navigationTwo = links.filter(

        (item) =>
            Number(item.column_number) === 2

    );


    // ======================================
    // FOOTER VISIBILITY
    // ======================================

    if (loading || error || !settings) {

        return null;

    }

    if (Number(settings.is_active ?? 1) === 0) {

        return null;

    }


    // ======================================
    // CONTACT INFORMATION
    // ======================================

    const phone = settings.phone || "";

    const email = settings.email || "";

    const address = settings.address || "";


    const phoneLink = getPhoneLink(

        phone,

        settings.phone_link

    );


    const emailLink = getEmailLink(

        email,

        settings.email_link

    );


    // ======================================
    // FOOTER BACKGROUND
    // ======================================

    const backgroundColor = validColor(

        settings.background_color

    );


    // ======================================
    // FOOTER DESIGN
    // ======================================

    return (

        <footer
            className="site-footer"
            id="footer"
            style={{
                backgroundColor: backgroundColor,
            }}
        >

            <div className="footer-container">

                <div className="footer-grid">


                    {/* COMPANY LOGO AND DESCRIPTION */}

                    <div className="footer-company">

                        <a
                            href="#home"
                            className="footer-logo-link"
                        >

                            {!fallbackError ? (

                                <img
                                    src={
                                        logoError
                                            ? DEFAULT_LOGO
                                            : logoUrl
                                    }
                                    alt={
                                        settings.company_name ||
                                        "Corelane"
                                    }
                                    className="footer-logo"
                                    loading="lazy"
                                    onError={() => {

                                        if (
                                            logoError ||
                                            logoUrl === DEFAULT_LOGO
                                        ) {

                                            setFallbackError(true);

                                        } else {

                                            setLogoError(true);

                                        }

                                    }}
                                />

                            ) : (

                                <span className="footer-company-name">

                                    {settings.company_name ||
                                        "Corelane"}

                                </span>

                            )}

                        </a>


                        {settings.description && (

                            <p className="footer-description">

                                {settings.description}

                            </p>

                        )}

                    </div>


                    {/* FIRST NAVIGATION COLUMN */}

                    <nav
                        className="footer-navigation"
                        aria-label="Footer navigation"
                    >

                        {navigationOne.map((item) => (

                            <a
                                key={item.id}
                                href={safeLink(item.link)}
                            >

                                {item.label}

                            </a>

                        ))}

                    </nav>


                    {/* SECOND NAVIGATION COLUMN */}

                    <nav
                        className="footer-navigation"
                        aria-label="Additional navigation"
                    >

                        {navigationTwo.map((item) => (

                            <a
                                key={item.id}
                                href={safeLink(item.link)}
                            >

                                {item.label}

                            </a>

                        ))}

                    </nav>


                    {/* CONTACT INFORMATION */}

                    <div className="footer-contact">


                        {/* PHONE NUMBER */}

                        {phone && (

                            phoneLink ? (

                                <a href={phoneLink}>

                                    {phone}

                                </a>

                            ) : (

                                <p>{phone}</p>

                            )

                        )}


                        {/* EMAIL ADDRESS */}

                        {email && (

                            emailLink ? (

                                <a href={emailLink}>

                                    {email}

                                </a>

                            ) : (

                                <p>{email}</p>

                            )

                        )}


                        {/* BUSINESS ADDRESS */}

                        {address && (

                            <p className="footer-address">

                                {address}

                            </p>

                        )}

                    </div>

                </div>


                {/* COPYRIGHT */}

                {settings.copyright_text && (

                    <div className="footer-bottom">

                        <p>

                            {settings.copyright_text}

                        </p>

                    </div>

                )}

            </div>

        </footer>

    );

}
