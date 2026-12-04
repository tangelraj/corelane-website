
import { useState, useEffect } from "react";

import {
    Laptop,
    MonitorCheck,
    Monitor,
    ArrowRight,
    Cpu,
    HardDrive,
    Keyboard,
    Mouse,
    Printer,
    Wifi,
    Settings,
    Wrench,
    ShieldCheck,
    Headphones,
    Package,
    Smartphone,
    CheckCircle,
    Zap,
} from "lucide-react";

import useApi from "../hooks/useApi";

import { getImageUrl } from "../services/api";

import "../styles/featured.css";


// ==========================================
// DEFAULT IMAGE
// ==========================================

const defaultImage = "/images/featured-laptop.png";


// ==========================================
// ICON MAP
// ==========================================

const iconMap = {

    laptop: Laptop,

    desktop: MonitorCheck,

    monitorcheck: MonitorCheck,

    monitor: Monitor,

    cpu: Cpu,

    harddrive: HardDrive,

    keyboard: Keyboard,

    mouse: Mouse,

    printer: Printer,

    wifi: Wifi,

    settings: Settings,

    wrench: Wrench,

    shieldcheck: ShieldCheck,

    headphones: Headphones,

    package: Package,

    smartphone: Smartphone,

    checkcircle: CheckCircle,

    zap: Zap,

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
// FEATURED COMPONENT
// ==========================================

export default function Featured() {


    // ======================================
    // FETCH FEATURED API
    // ======================================

    const {

        data,

        loading,

        error,

    } = useApi("featured.php");


    // ======================================
    // SECTION DATA
    // ======================================

    const section = data?.section ?? null;


    // ======================================
    // IMAGE URL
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


    // ======================================
    // HANDLE IMAGE ERROR
    // ======================================

    function handleImageError() {

        if (currentImage !== defaultImage) {

            setCurrentImage(defaultImage);

        } else {

            setImageError(true);

        }

    }


    // ======================================
    // API ERROR HANDLING
    // ======================================

    useEffect(() => {

        if (error) {

            console.error("Featured API:", error);

        }

    }, [error]);


    // ======================================
    // ACTIVE FEATURE ITEMS
    // ======================================

    const features = Array.isArray(data?.items)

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
    // LOADING AND SECTION VISIBILITY
    // ======================================

    if (loading || error || !section) {

        return null;

    }


    if (Number(section.is_active ?? 1) === 0) {

        return null;

    }


    // ======================================
    // PRESERVE ORIGINAL TITLE FORMAT
    // ======================================

    const fullTitle = String(

        section.title || ""

    ).trim();


    const hasSecondTitle =

        /\s+that fits$/i.test(fullTitle);


    const mainTitle = hasSecondTitle

        ? fullTitle.replace(/\s+that fits$/i, "")

        : fullTitle;


    const secondTitle = hasSecondTitle

        ? fullTitle.match(/\bthat fits$/i)[0]

        : "";


    const highlightedTitle =

        section.highlighted_title || "";


    // ======================================
    // FEATURED DESIGN
    // ======================================

    return (

        <section
            className="featured-section"
            id="featured"
        >

            <div className="featured-container">


                {/* LEFT SIDE IMAGE */}

                <div className="featured-visual">

                    {!imageError ? (

                        <img

                            src={currentImage}

                            alt="Laptop and computer sales"

                            className="featured-image"

                            loading="lazy"

                            onError={handleImageError}

                        />

                    ) : (

                        <div
                            className="featured-image-placeholder"
                        >

                            <Laptop

                                size={85}

                                strokeWidth={1.2}

                            />

                        </div>

                    )}

                </div>


                {/* RIGHT SIDE CONTENT */}

                <div className="featured-content">


                    {/* Badge */}

                    {section.badge_text && (

                        <span className="featured-badge">

                            {section.badge_text}

                        </span>

                    )}


                    {/* Main Heading */}

                    <h2 className="featured-title">

                        {mainTitle}

                        {(secondTitle ||
                          highlightedTitle) && (

                            <>

                                <br />

                                {secondTitle}

                                {secondTitle &&
                                 highlightedTitle && " "}

                                {highlightedTitle && (

                                    <span>

                                        {highlightedTitle}

                                    </span>

                                )}

                            </>

                        )}

                    </h2>


                    {/* Description */}

                    {section.description && (

                        <p className="featured-description">

                            {section.description}

                        </p>

                    )}


                    {/* DYNAMIC FEATURE CARDS */}

                    {features.length > 0 && (

                        <div className="featured-features">

                            {features.map(item => {


                                const Icon = getIcon(

                                    item.icon

                                );


                                const iconColor = validColor(

                                    item.icon_color,

                                    "#68188b"

                                );


                                const backgroundColor = validColor(

                                    item.background_color,

                                    "#f1e4f8"

                                );


                                const colorClass =

                                    iconColor.toLowerCase()
                                    === "#df8437"

                                        ? "orange"

                                        : "purple";


                                return (

                                    <article

                                        className={
                                            `featured-feature-card ${colorClass}`
                                        }

                                        key={item.id}

                                        style={{

                                            backgroundColor:
                                                backgroundColor,

                                        }}

                                    >


                                        {/* Feature Icon */}

                                        <div

                                            className="featured-feature-icon"

                                            style={{

                                                color: iconColor,

                                            }}

                                        >

                                            <Icon

                                                size={30}

                                                strokeWidth={1.8}

                                            />

                                        </div>


                                        {/* Feature Text */}

                                        <div
                                            className="featured-feature-text"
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

                                    </article>

                                );

                            })}

                        </div>

                    )}


                    {/* ENQUIRY BUTTON */}

                    {section.button_text &&
                     section.button_link && (

                        <a

                            href={section.button_link}

                            className="featured-button"

                        >

                            {section.button_text}

                            <ArrowRight size={16} />

                        </a>

                    )}

                </div>

            </div>

        </section>

    );

}
