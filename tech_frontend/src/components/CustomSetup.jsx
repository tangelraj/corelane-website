
import { useState, useEffect } from "react";

import {
    Laptop,
    ShieldCheck,
    Headphones,
    Zap,
    ArrowRight,
    Monitor,
    Cpu,
    Settings,
    Wrench,
    Wifi,
    Printer,
    Keyboard,
    Mouse,
    HardDrive,
    Package,
    CheckCircle,
    Award,
    Smartphone,
    Network,
    Shield,
} from "lucide-react";

import useApi from "../hooks/useApi";

import { getImageUrl } from "../services/api";

import "../styles/custom-setup.css";


// ==========================================
// DEFAULT IMAGE
// ==========================================

const defaultImage =
    "/images/complete-computer-setup.png";


// ==========================================
// ICON MAP
// ==========================================

const iconMap = {

    laptop: Laptop,

    shield: ShieldCheck,

    shieldcheck: ShieldCheck,

    headphones: Headphones,

    zap: Zap,

    monitor: Monitor,

    cpu: Cpu,

    settings: Settings,

    wrench: Wrench,

    wifi: Wifi,

    printer: Printer,

    keyboard: Keyboard,

    mouse: Mouse,

    harddrive: HardDrive,

    package: Package,

    checkcircle: CheckCircle,

    award: Award,

    smartphone: Smartphone,

    network: Network,

    security: Shield,

};


// ==========================================
// GET DYNAMIC ICON
// ==========================================

function getIcon(iconName) {

    const key = String(iconName || "")

        .toLowerCase()

        .replace(/[^a-z0-9]/g, "");

    return iconMap[key] || Laptop;

}


// ==========================================
// VALIDATE COLOR
// ==========================================

function validColor(color, fallback) {

    return /^#[0-9a-f]{6}$/i.test(color || "")

        ? color

        : fallback;

}


// ==========================================
// VALIDATE LINK
// ==========================================

function safeLink(value) {

    const link = String(value || "").trim();

    if (!link || /[\s\\\x00-\x1f\x7f]/.test(link)) {

        return "";

    }

    if (
        link.startsWith("#") ||
        (
            link.startsWith("/") &&
            !link.startsWith("//")
        )
    ) {

        return link;

    }

    try {

        const url = new URL(link);

        if (
            url.protocol === "https:" ||
            url.protocol === "http:"
        ) {

            return link;

        }

    } catch {

        return "";

    }

    return "";

}


// ==========================================
// CUSTOM SETUP COMPONENT
// ==========================================

export default function CustomSetup() {


    // ======================================
    // FETCH WHY CHOOSE US API
    // ======================================

    const {

        data,

        loading,

        error,

    } = useApi("why_choose.php");


    // ======================================
    // SECTION DATA
    // ======================================

    const section = data?.section ?? null;


    // ======================================
    // DYNAMIC IMAGE
    // ======================================

    const imageUrl = getImageUrl(

        section?.image,

        defaultImage

    );


    const [currentImage, setCurrentImage] =
        useState(imageUrl);


    const [imageError, setImageError] =
        useState(false);


    useEffect(() => {

        setCurrentImage(imageUrl);

        setImageError(false);

    }, [imageUrl]);


    function handleImageError() {

        if (currentImage !== defaultImage) {

            setCurrentImage(defaultImage);

        } else {

            setImageError(true);

        }

    }


    // ======================================
    // ACTIVE TIMELINE ITEMS
    // ======================================

    const items = Array.isArray(data?.items)

        ? data.items

            .filter(item =>

                Number(item.is_active ?? 1) === 1

            )

            .sort((a, b) =>

                Number(a.display_order ?? 0) -

                Number(b.display_order ?? 0)

                ||

                Number(a.id) - Number(b.id)

            )

        : [];


    // ======================================
    // API ERROR HANDLING
    // ======================================

    useEffect(() => {

        if (error) {

            console.error("Why Choose Us API:", error);

        }

    }, [error]);


    // ======================================
    // SECTION VISIBILITY
    // ======================================

    if (loading || error || !section) {

        return null;

    }


    if (Number(section.is_active ?? 1) === 0) {

        return null;

    }


    // ======================================
    // PRESERVE ORIGINAL HEADING DESIGN
    // ======================================

    const mainTitle = String(

        section.title || ""

    ).trim();


    const fullHighlight = String(

        section.highlighted_title || ""

    ).trim();


    const titleParts = fullHighlight

        ? fullHighlight.split(/\s+/)

        : [];


    const highlightedTitle =

        titleParts[0] || "";


    const remainingTitle =

        titleParts.slice(1).join(" ");


    const hasFinalDot =

        remainingTitle.endsWith(".");


    const secondTitle = hasFinalDot

        ? remainingTitle.slice(0, -1)

        : remainingTitle;


    // ======================================
    // CUSTOM SETUP DESIGN
    // ======================================

    return (

        <section

            className="custom-setup-section"

            id="custom-setup"

        >

            <div className="custom-setup-container">


                {/* SECTION HEADING */}

                <div className="custom-setup-heading">


                    {/* Badge */}

                    {section.badge_text && (

                        <span className="custom-setup-badge">

                            {section.badge_text}

                        </span>

                    )}


                    {/* Main Heading */}

                    <h2 className="custom-setup-title">

                        {mainTitle}


                        {highlightedTitle && (

                            <>

                                {" "}

                                <em>

                                    {highlightedTitle}

                                </em>

                            </>

                        )}


                        {secondTitle && (

                            <>

                                <br />

                                {secondTitle}

                            </>

                        )}


                        {hasFinalDot && (

                            <span className="custom-setup-dot">

                                .

                            </span>

                        )}

                    </h2>


                    {/* Optional Description */}

                    {section.description && (

                        <p className="custom-setup-description">

                            {section.description}

                        </p>

                    )}

                </div>


                {/* MAIN CONTENT */}

                <div className="custom-setup-grid">


                    {/* LEFT SIDE IMAGE */}

                    <div className="custom-setup-visual">

                        {!imageError ? (

                            <img

                                src={currentImage}

                                alt="Complete desktop computer setup"

                                className="custom-setup-image"

                                loading="lazy"

                                onError={handleImageError}

                            />

                        ) : (

                            <div
                                className="custom-setup-image-placeholder"
                            >

                                <Monitor

                                    size={90}

                                    strokeWidth={1.2}

                                />

                            </div>

                        )}

                    </div>


                    {/* RIGHT SIDE TIMELINE CARDS */}

                    {items.length > 0 && (

                        <div className="custom-setup-items">

                            {items.map((item, index) => {


                                // Dynamic Icon

                                const Icon = getIcon(

                                    item.icon

                                );


                                // Default alternating colors

                                const defaultOrange =

                                    index % 2 === 0;


                                const iconColor = validColor(

                                    item.icon_color,

                                    defaultOrange

                                        ? "#df8437"

                                        : "#68188b"

                                );


                                const colorClass =

                                    iconColor.toLowerCase()
                                    === "#df8437"

                                        ? "orange"

                                        : "purple";


                                const backgroundColor = validColor(

                                    item.background_color,

                                    colorClass === "orange"

                                        ? "#fcf1e4"

                                        : "#f1e4f8"

                                );


                                const link = safeLink(

                                    item.link

                                );


                                const CardTag = link

                                    ? "a"

                                    : "div";


                                return (

                                    <div

                                        className={
                                            `custom-setup-row ${colorClass}`
                                        }

                                        key={item.id}

                                        style={{

                                            "--setup-icon-color":
                                                iconColor,

                                            "--setup-icon-background":
                                                backgroundColor,

                                        }}

                                    >


                                        {/* TIMELINE POINT */}

                                        <span

                                            className="custom-setup-point"

                                            aria-hidden="true"

                                        />


                                        {/* INFORMATION CARD */}

                                        <CardTag

                                            href={
                                                link || undefined
                                            }

                                            className="custom-setup-card"

                                        >


                                            {/* Dynamic Icon */}

                                            <div
                                                className="custom-setup-icon"
                                            >

                                                <Icon

                                                    size={30}

                                                    strokeWidth={1.8}

                                                />

                                            </div>


                                            {/* Dynamic Text */}

                                            <div
                                                className="custom-setup-card-content"
                                            >

                                                <h3>

                                                    {item.title}

                                                </h3>


                                                {item.description && (

                                                    <p>

                                                        {item.description}

                                                    </p>

                                                )}

                                            </div>


                                            {/* Arrow Button */}

                                            {link && (

                                                <div
                                                    className="custom-setup-arrow"
                                                >

                                                    <ArrowRight

                                                        size={17}

                                                    />

                                                </div>

                                            )}

                                        </CardTag>

                                    </div>

                                );

                            })}

                        </div>

                    )}

                </div>

            </div>

        </section>

    );

}
