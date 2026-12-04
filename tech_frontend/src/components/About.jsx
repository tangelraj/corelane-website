
import { useState, useEffect } from "react";

import {
    Monitor,
    Settings,
    Mic,
    ShieldCheck,
    ArrowRight,
    Laptop,
    Wrench,
    Headphones,
    Cpu,
    Wifi,
    Printer,
    Keyboard,
    Mouse,
    HardDrive,
    CheckCircle,
    Award,
    Zap,
    Package,
    Shield,
} from "lucide-react";

import useApi from "../hooks/useApi";

import { getImageUrl } from "../services/api";

import "../styles/about.css";


// ==========================================
// DEFAULT IMAGE
// ==========================================

const defaultImage = "/images/about-computer.png";


// ==========================================
// ICON MAP
// ==========================================

const iconMap = {

    monitor: Monitor,

    settings: Settings,

    mic: Mic,

    shieldcheck: ShieldCheck,

    laptop: Laptop,

    wrench: Wrench,

    headphones: Headphones,

    cpu: Cpu,

    wifi: Wifi,

    printer: Printer,

    keyboard: Keyboard,

    mouse: Mouse,

    harddrive: HardDrive,

    checkcircle: CheckCircle,

    award: Award,

    zap: Zap,

    package: Package,

    shield: Shield,

};


// ==========================================
// GET DYNAMIC ICON
// ==========================================

function getIcon(iconName, fallback = Monitor) {

    const key = String(iconName || "")

        .toLowerCase()

        .replace(/[^a-z0-9]/g, "");

    return iconMap[key] || fallback;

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
// ABOUT COMPONENT
// ==========================================

export default function About() {


    // ======================================
    // FETCH ABOUT API
    // ======================================

    const {

        data,

        loading,

        error,

    } = useApi("about.php");


    const [imageError, setImageError] =
        useState(false);


    // ======================================
    // SECTION DATA
    // ======================================

    const section = data?.section ?? null;


    // ======================================
    // ABOUT IMAGE
    // ======================================

    const imageUrl = getImageUrl(

        section?.image,

        defaultImage

    );


    useEffect(() => {

        setImageError(false);

    }, [imageUrl]);


    // ======================================
    // ERROR HANDLING
    // ======================================

    useEffect(() => {

        if (error) {

            console.error("About API:", error);

        }

    }, [error]);


    // ======================================
    // ACTIVE FEATURES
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
    // LOADING AND VISIBILITY
    // ======================================

    if (loading || error || !section) {

        return null;

    }


    if (Number(section.is_active ?? 1) === 0) {

        return null;

    }


    // ======================================
    // HEADING FORMAT
    // ======================================

    const highlightedText =

        String(section.highlighted_title || "").trim();


    const hasPrefix =

        /^for\s+/i.test(highlightedText);


    const prefixTitle = hasPrefix

        ? highlightedText.split(/\s+/)[0]

        : "";


    const highlightedTitle = hasPrefix

        ? highlightedText.replace(/^for\s+/i, "")

        : highlightedText;


    // ======================================
    // FLOATING CARD ICONS
    // ======================================

    const ReliableIcon = getIcon(

        section.first_badge_icon,

        ShieldCheck

    );


    const QualityIcon = getIcon(

        section.second_badge_icon,

        Monitor

    );


    // ======================================
    // ABOUT DESIGN
    // ======================================

    return (

        <section
            className="about-section"
            id="about"
        >

            <div className="about-container">


                {/* LEFT SIDE CONTENT */}

                <div className="about-content">


                    {/* Orange Badge */}

                    {section.badge_text && (

                        <span className="about-badge">

                            {section.badge_text}

                        </span>

                    )}


                    {/* Main Heading */}

                    <h2 className="about-title">

                        {section.title}

                        {highlightedText && (

                            <>

                                <br />

                                {prefixTitle && (

                                    <>

                                        <span
                                            className="about-title-prefix"
                                        >

                                            {prefixTitle}

                                        </span>

                                        {" "}

                                    </>

                                )}

                                <span
                                    className="about-title-highlight"
                                >

                                    {highlightedTitle}

                                </span>

                            </>

                        )}

                    </h2>


                    {/* Description */}

                    {section.description && (

                        <p className="about-description">

                            {section.description}

                        </p>

                    )}


                    {/* Dynamic Features */}

                    {features.length > 0 && (

                        <div className="about-features">

                            {features.map((item) => {


                                const Icon = getIcon(

                                    item.icon,

                                    Monitor

                                );


                                const iconColor = validColor(

                                    item.icon_color,

                                    "#7442d7"

                                );


                                const backgroundColor = validColor(

                                    item.background_color,

                                    "#f1ecfa"

                                );


                                const isOrange =

                                    iconColor.toLowerCase()

                                    === "#df8437";


                                const colorClass = isOrange

                                    ? "orange"

                                    : "purple";


                                const arrowColor = isOrange

                                    ? "purple"

                                    : "orange";


                                return (

                                    <article
                                        className="about-feature-item"
                                        key={item.id}
                                    >


                                        {/* Feature Icon */}

                                        <div

                                            className={
                                                `about-feature-icon ${colorClass}`
                                            }

                                            style={{

                                                color: iconColor,

                                                backgroundColor:
                                                    backgroundColor,

                                            }}

                                        >

                                            <Icon
                                                size={24}
                                                strokeWidth={1.8}
                                            />

                                        </div>


                                        {/* Feature Title */}

                                        <h3>

                                            {item.title}

                                        </h3>


                                        {/* Feature Description */}

                                        {item.description && (

                                            <p>

                                                {item.description}

                                            </p>

                                        )}


                                        {/* Arrow Button */}

                                        {item.link && (

                                            <a

                                                href={item.link}

                                                className={
                                                    `about-feature-arrow ${arrowColor}`
                                                }

                                                aria-label={
                                                    `Explore ${item.title}`
                                                }

                                            >

                                                <ArrowRight size={16} />

                                            </a>

                                        )}

                                    </article>

                                );

                            })}

                        </div>

                    )}

                </div>


                {/* RIGHT SIDE IMAGE */}

                <div className="about-visual">


                    {/* Decorative Curves */}

                    <div
                        className="about-purple-shape"
                        aria-hidden="true"
                    ></div>

                    <div
                        className="about-gold-curve"
                        aria-hidden="true"
                    ></div>

                    <div
                        className="about-purple-curve"
                        aria-hidden="true"
                    ></div>


                    {/* Computer Setup Image */}

                    <div className="about-image-wrapper">

                        {!imageError ? (

                            <img

                                src={imageUrl}

                                alt="Laptop and desktop computer setup"

                                className="about-image"

                                loading="lazy"

                                onError={(event) => {

                                    const image = event.currentTarget;

                                    if (
                                        image.getAttribute("src")
                                        !== defaultImage
                                    ) {

                                        image.src = defaultImage;

                                    } else {

                                        setImageError(true);

                                    }

                                }}

                            />

                        ) : (

                            <div className="about-image-placeholder">

                                <Monitor
                                    size={70}
                                    strokeWidth={1.3}
                                />

                            </div>

                        )}

                    </div>


                    {/* Reliable Solutions Card */}

                    {(section.first_badge_title ||
                      section.first_badge_description) && (

                        <div
                            className="about-floating-card reliable-card"
                        >

                            <div
                                className="about-floating-icon orange"
                            >

                                <ReliableIcon
                                    size={22}
                                    strokeWidth={1.7}
                                />

                            </div>


                            <div className="about-floating-text">

                                {section.first_badge_title && (

                                    <h4>

                                        {section.first_badge_title}

                                    </h4>

                                )}


                                {section.first_badge_description && (

                                    <p>

                                        {section.first_badge_description}

                                    </p>

                                )}

                            </div>

                        </div>

                    )}


                    {/* Quality Products Card */}

                    {(section.second_badge_title ||
                      section.second_badge_description) && (

                        <div
                            className="about-floating-card quality-card"
                        >

                            <div
                                className="about-floating-icon purple"
                            >

                                <QualityIcon
                                    size={22}
                                    strokeWidth={1.7}
                                />

                            </div>


                            <div className="about-floating-text">

                                {section.second_badge_title && (

                                    <h4>

                                        {section.second_badge_title}

                                    </h4>

                                )}


                                {section.second_badge_description && (

                                    <p>

                                        {section.second_badge_description}

                                    </p>

                                )}

                            </div>

                        </div>

                    )}


                    {/* Decorative Dots */}

                    <div
                        className="about-dots"
                        aria-hidden="true"
                    ></div>

                </div>

            </div>

        </section>

    );

}
