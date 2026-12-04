
import { useState, useEffect } from "react";

import {
    Monitor,
    Cpu,
    Printer,
    Keyboard,
    Router,
    Cable,
    Laptop,
    Mouse,
    Wifi,
    HardDrive,
    Settings,
    Wrench,
    Headphones,
    Smartphone,
    Network,
    Package,
    ShieldCheck,
    ArrowRight,
} from "lucide-react";

import useApi from "../hooks/useApi";

import { getImageUrl } from "../services/api";

import "../styles/solutions.css";


// ==========================================
// DEFAULT IMAGE
// ==========================================

const defaultImage =
    "/images/complete-computer-setup.png";


// ==========================================
// ICON MAP
// ==========================================

const iconMap = {

    monitor: Monitor,

    cpu: Cpu,

    printer: Printer,

    keyboard: Keyboard,

    router: Router,

    cable: Cable,

    laptop: Laptop,

    mouse: Mouse,

    wifi: Wifi,

    harddrive: HardDrive,

    settings: Settings,

    wrench: Wrench,

    headphones: Headphones,

    smartphone: Smartphone,

    network: Network,

    package: Package,

    shieldcheck: ShieldCheck,

};


// ==========================================
// GET DYNAMIC ICON
// ==========================================

function getIcon(iconName) {

    const key = String(iconName || "")

        .toLowerCase()

        .replace(/[^a-z0-9]/g, "");

    return iconMap[key] || Monitor;

}


// ==========================================
// VALIDATE COLOR
// ==========================================

function validColor(color) {

    return /^#[0-9a-f]{6}$/i.test(color || "")

        ? color

        : undefined;

}


// ==========================================
// VALIDATE LINKS
// ==========================================

function safeLink(value) {

    const link = String(value || "").trim();

    if (!link || /[\s\\]/.test(link)) {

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
// SOLUTIONS COMPONENT
// ==========================================

export default function Solutions() {


    // ======================================
    // FETCH SOLUTIONS API
    // ======================================

    const {

        data,

        loading,

        error,

    } = useApi("solutions.php");


    // ======================================
    // SECTION DATA
    // ======================================

    const section = data?.section ?? null;


    // ======================================
    // MAIN IMAGE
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
    // BACKGROUND IMAGE
    // ======================================

    const backgroundImage = getImageUrl(

        section?.background_image,

        ""

    );


    // ======================================
    // ACTIVE CATEGORY ITEMS
    // ======================================

    const categories = Array.isArray(data?.items)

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

            console.error("Solutions API:", error);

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
    // SOLUTIONS DESIGN
    // ======================================

    return (

        <section

            className="solutions-section"

            id="solutions"

            style={

                backgroundImage

                    ? {

                        backgroundImage:
                            `url(${JSON.stringify(backgroundImage)})`,

                        backgroundSize: "cover",

                        backgroundPosition: "center",

                        backgroundRepeat: "no-repeat",

                    }

                    : undefined

            }

        >


            {/* Background Decorations */}

            <div
                className="solutions-curve solutions-curve-top"
                aria-hidden="true"
            />

            <div
                className="solutions-curve solutions-curve-bottom"
                aria-hidden="true"
            />

            <div
                className="solutions-glow"
                aria-hidden="true"
            />


            <div className="solutions-container">


                {/* SECTION HEADING */}

                <div className="solutions-heading">


                    {/* Optional Badge */}

                    {section.badge_text && (

                        <span className="solutions-badge">

                            {section.badge_text}

                        </span>

                    )}


                    <h2>

                        {section.title}

                        {section.highlighted_title && (

                            <>

                                {" "}

                                <span
                                    className="solutions-title-highlight"
                                >

                                    {section.highlighted_title}

                                </span>

                            </>

                        )}

                    </h2>


                    {section.description && (

                        <p>

                            {section.description}

                        </p>

                    )}

                </div>


                {/* COMPLETE COMPUTER IMAGE */}

                <div className="solutions-image-frame">

                    <div className="solutions-image-wrapper">

                        {!imageError ? (

                            <img

                                src={currentImage}

                                alt="Complete computer setup and accessories"

                                className="solutions-image"

                                loading="lazy"

                                onError={handleImageError}

                            />

                        ) : (

                            <div
                                className="solutions-image-placeholder"
                            >

                                <Monitor

                                    size={90}

                                    strokeWidth={1.2}

                                />

                            </div>

                        )}

                    </div>

                </div>


                {/* DYNAMIC PRODUCT CATEGORY ICONS */}

                {categories.length > 0 && (

                    <div className="solutions-categories">

                        {categories.map(item => {


                            const Icon = getIcon(item.icon);


                            const iconColor = validColor(

                                item.icon_color

                            );


                            const backgroundColor = validColor(

                                item.background_color

                            );


                            const link = safeLink(item.link);


                            const content = (

                                <>

                                    <div

                                        className="solutions-category-icon"

                                        style={{

                                            color: iconColor,

                                            backgroundColor:
                                                backgroundColor,

                                        }}

                                    >

                                        <Icon

                                            size={28}

                                            strokeWidth={1.5}

                                        />

                                    </div>


                                    <span>

                                        {item.title}

                                    </span>

                                </>

                            );


                            return link ? (

                                <a

                                    href={link}

                                    className="solutions-category"

                                    key={item.id}

                                >

                                    {content}

                                </a>

                            ) : (

                                <div

                                    className="solutions-category"

                                    key={item.id}

                                >

                                    {content}

                                </div>

                            );

                        })}

                    </div>

                )}


                {/* OPTIONAL ENQUIRY BUTTON */}

                {section.button_text &&
                 safeLink(section.button_link) && (

                    <div className="solutions-button-wrapper">

                        <a

                            href={safeLink(section.button_link)}

                            className="solutions-button"

                        >

                            {section.button_text}

                            <ArrowRight size={16} />

                        </a>

                    </div>

                )}

            </div>

        </section>

    );

}
