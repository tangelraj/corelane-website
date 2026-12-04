
import { useEffect } from "react";

import {
    Wrench,
    Monitor,
    Gauge,
    HardDrive,
    ArrowRight,
    Laptop,
    Wifi,
    Settings,
    ShieldCheck,
    Headphones,
    Printer,
    Cpu,
    Network,
    Zap,
    CheckCircle,
    Smartphone,
    Keyboard,
    Mouse,
} from "lucide-react";

import useApi from "../hooks/useApi";

import { getImageUrl } from "../services/api";

import "../styles/services.css";


// ==========================================
// DEFAULT SECTION CONTENT
// ==========================================

const defaultServicesData = {

    badge_text: "LAPTOP & COMPUTER SERVICE",

    title: "When something isn't right,",

    highlighted_title: "bring it in.",

    description:
        "Describe the problem you're facing and we'll get back to you about service for your laptop or desktop.",

    button_text: "Enquire for Service",

    button_link: "#contact",

    background_image: "/images/computer-repair.png",

    is_active: 1,

};


// ==========================================
// DEFAULT SERVICE CARDS
// ==========================================

const defaultServiceItems = [

    {
        id: 1,

        icon: "Wrench",

        icon_color: "#df8437",

        background_color: "#fbefe3",

        title: "Laptop service",

        description:
            "Help when your laptop isn't working as it should.",

        display_order: 1,

        is_active: 1,
    },

    {
        id: 2,

        icon: "Monitor",

        icon_color: "#7442d7",

        background_color: "#eee7fa",

        title: "Desktop service",

        description:
            "Support for desktop computers at home or work.",

        display_order: 2,

        is_active: 1,
    },

    {
        id: 3,

        icon: "Gauge",

        icon_color: "#7442d7",

        background_color: "#eee7fa",

        title: "Slow performance",

        description:
            "Look into sluggish startup and everyday slowness.",

        display_order: 3,

        is_active: 1,
    },

    {
        id: 4,

        icon: "HardDrive",

        icon_color: "#df8437",

        background_color: "#fbefe3",

        title: "Hardware issues",

        description:
            "Check components that may need attention.",

        display_order: 4,

        is_active: 1,
    },

];


// ==========================================
// DYNAMIC ICON MAP
// ==========================================

const iconMap = {

    wrench: Wrench,

    monitor: Monitor,

    gauge: Gauge,

    hardware: HardDrive,

    harddrive: HardDrive,

    laptop: Laptop,

    wifi: Wifi,

    settings: Settings,

    shieldcheck: ShieldCheck,

    headphones: Headphones,

    printer: Printer,

    cpu: Cpu,

    network: Network,

    zap: Zap,

    checkcircle: CheckCircle,

    smartphone: Smartphone,

    keyboard: Keyboard,

    mouse: Mouse,

};


// ==========================================
// GET DYNAMIC ICON
// ==========================================

function getServiceIcon(iconName) {

    const name = String(iconName || "")
        .replace(/[\s_-]/g, "")
        .toLowerCase();

    return Object.prototype.hasOwnProperty.call(
        iconMap,
        name
    )
        ? iconMap[name]
        : Wrench;

}


// ==========================================
// VALIDATE COLORS
// ==========================================

function getValidColor(color, fallback) {

    return (
        typeof color === "string" &&
        /^#[0-9a-fA-F]{6}$/.test(color)
    )

        ? color

        : fallback;

}


// ==========================================
// SERVICES COMPONENT
// ==========================================

export default function Services() {


    // ======================================
    // LOAD SERVICES API
    // ======================================

    const {
        data,
        loading,
        error,
    } = useApi("services.php");


    // ======================================
    // NORMALIZE API RESPONSE
    // ======================================

    const apiSection =

        data?.section ??

        data?.services_section ??

        data?.settings ??

        (
            data &&
            !Array.isArray(data) &&
            Object.prototype.hasOwnProperty.call(
                data,
                "title"
            )
                ? data
                : null
        );


    const apiItems = Array.isArray(data)

        ? data

        : data?.items ??
          data?.services ??
          data?.service_items ??
          null;


    // ======================================
    // SECTION CONTENT
    // ======================================

    const section = apiSection ||
        defaultServicesData;


    const servicesData = {

        badgeText:
            section.badge_text || "",

        title:
            section.title || "",

        highlightedTitle:
            section.highlighted_title || "",

        description:
            section.description || "",

        buttonText:
            section.button_text || "",

        buttonLink:
            section.button_link || "",

        backgroundImage: getImageUrl(

            section.background_image,

            defaultServicesData.background_image

        ),

    };


    // ======================================
    // FILTER AND SORT SERVICE CARDS
    // ======================================

    const serviceItems = Array.isArray(apiItems)

        ? apiItems

            .filter(
                item =>
                    Number(item.is_active ?? 1) === 1
            )

            .sort(
                (a, b) =>

                    Number(a.display_order ?? 0) -
                    Number(b.display_order ?? 0)

                    ||

                    Number(a.id) - Number(b.id)
            )

        : defaultServiceItems;


    // ======================================
    // API ERROR HANDLING
    // ======================================

    useEffect(() => {

        if (error) {

            console.error(
                "Services API:",
                error
            );

        }

    }, [error]);


    // ======================================
    // SECTION VISIBILITY
    // ======================================

    if (
        !loading &&
        !error &&
        (
            data === null ||

            (
                data &&
                Object.prototype.hasOwnProperty.call(
                    data,
                    "section"
                ) &&
                data.section === null
            ) ||

            (
                data &&
                Object.prototype.hasOwnProperty.call(
                    data,
                    "services_section"
                ) &&
                data.services_section === null
            ) ||

            Number(section.is_active ?? 1) === 0
        )
    ) {

        return null;

    }


    // ======================================
    // SERVICES DESIGN
    // ======================================

    return (

        <section
            className="repair-services-section"
            id="services"
        >

            <div className="container repair-services-container">


                {/* Computer Repair Background */}

                <div
                    className="repair-background"
                    style={{
                        backgroundImage:
                            `url("${servicesData.backgroundImage}")`,
                    }}
                    role="img"
                    aria-label="Computer repair and service"
                >

                    {/* Orange Badge */}

                    {servicesData.badgeText && (

                        <span className="repair-image-badge">

                            {servicesData.badgeText}

                        </span>

                    )}

                </div>


                {/* Bottom Content */}

                <div className="repair-bottom-content">


                    {/* Floating Left Card */}

                    <div className="repair-card-wrapper">

                        <div className="repair-orange-decoration"></div>


                        <div className="repair-content-card">

                            <h2 className="repair-title">

                                {servicesData.title}{" "}

                                {servicesData.highlightedTitle && (

                                    <span>

                                        {servicesData.highlightedTitle}

                                    </span>

                                )}

                            </h2>


                            {servicesData.description && (

                                <p className="repair-description">

                                    {servicesData.description}

                                </p>

                            )}


                            {servicesData.buttonText &&
                             servicesData.buttonLink && (

                                <a
                                    href={servicesData.buttonLink}
                                    className="repair-button"
                                >

                                    {servicesData.buttonText}

                                    <ArrowRight size={16} />

                                </a>

                            )}

                        </div>

                    </div>


                    {/* Right Side Service Items */}

                    {serviceItems.length > 0 && (

                        <div className="repair-services-grid">

                            {serviceItems.map((item) => {


                                // Dynamic service icon

                                const Icon = getServiceIcon(
                                    item.icon
                                );


                                // Dynamic icon color

                                const iconColor = getValidColor(

                                    item.icon_color,

                                    "#df8437"

                                );


                                // Dynamic background color

                                const backgroundColor =
                                    getValidColor(

                                        item.background_color,

                                        "#fbefe3"

                                    );


                                // Preserve original color classes

                                const colorClass =
                                    iconColor.toLowerCase() ===
                                    "#7442d7"

                                        ? "purple"

                                        : "orange";


                                return (

                                    <div
                                        className="repair-service-item"
                                        key={item.id}
                                    >

                                        <div
                                            className={
                                                `repair-service-icon ${colorClass}`
                                            }
                                            style={{
                                                backgroundColor:
                                                    backgroundColor,

                                                color:
                                                    iconColor,
                                            }}
                                        >

                                            <Icon
                                                size={32}
                                                strokeWidth={1.7}
                                                color={iconColor}
                                            />

                                        </div>


                                        <div className="repair-service-text">

                                            <h3>

                                                {item.title}

                                            </h3>


                                            {item.description && (

                                                <p>

                                                    {item.description}

                                                </p>

                                            )}

                                        </div>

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
