
import { useEffect } from "react";

import {
    Laptop,
    Wifi,
    Wrench,
    Monitor,
    Settings,
    ShieldCheck,
    Headphones,
    HardDrive,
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

import "../styles/service-benefits.css";


// ==========================================
// AVAILABLE ICONS
// ==========================================

const benefitIcons = {

    Laptop,

    Wifi,

    Wrench,

    Monitor,

    Settings,

    ShieldCheck,

    Headphones,

    HardDrive,

    Printer,

    Cpu,

    Network,

    Zap,

    CheckCircle,

    Smartphone,

    Keyboard,

    Mouse,

};


// ==========================================
// DEFAULT SERVICE BENEFITS
// ==========================================

const defaultBenefitsData = [

    {
        id: 1,

        icon: "Laptop",

        title: "Laptop Services",

        description:
            "Speed up, fix and upgrade your laptop.",

        icon_color: "#ffffff",

        background_color: "#68188b",

        display_order: 1,

        is_active: 1,
    },

    {
        id: 2,

        icon: "Wifi",

        title: "Network Solutions",

        description:
            "Stay connected with reliable networking.",

        icon_color: "#ffffff",

        background_color: "#68188b",

        display_order: 2,

        is_active: 1,
    },

    {
        id: 3,

        icon: "Wrench",

        title: "Maintenance Plans",

        description:
            "Prevent issues with regular maintenance.",

        icon_color: "#ffffff",

        background_color: "#df8437",

        display_order: 3,

        is_active: 1,
    },

];


// ==========================================
// VALIDATE HEX COLOR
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
// SERVICE BENEFITS COMPONENT
// ==========================================

export default function ServiceBenefits() {


    // ======================================
    // LOAD API DATA
    // ======================================

    const {
        data,
        loading,
        error,
    } = useApi("service_benefits.php");


    // ======================================
    // NORMALIZE API RESPONSE
    // ======================================

    const apiBenefits = Array.isArray(data)

        ? data

        : data?.items ||
          data?.benefits ||
          data?.service_benefits ||
          null;


    // ======================================
    // FILTER AND SORT ACTIVE BENEFITS
    // ======================================

    const benefitsData = Array.isArray(apiBenefits)

        ? apiBenefits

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

        : defaultBenefitsData;


    // ======================================
    // API ERROR HANDLING
    // ======================================

    useEffect(() => {

        if (error) {

            console.error(
                "Service Benefits API:",
                error
            );

        }

    }, [error]);


    // ======================================
    // HIDE EMPTY SECTION
    // ======================================

    if (
        !loading &&
        !error &&
        Array.isArray(apiBenefits) &&
        benefitsData.length === 0
    ) {

        return null;

    }


    // ======================================
    // SERVICE BENEFITS DESIGN
    // ======================================

    return (

        <section className="service-benefits-section">

            <div className="container">

                <div className="service-benefits-grid">

                    {benefitsData.map((item) => {


                        // GET DYNAMIC ICON

                        const Icon =
                            Object.prototype.hasOwnProperty.call(
                                benefitIcons,
                                item.icon
                            )

                                ? benefitIcons[item.icon]

                                : CheckCircle;


                        // GET DYNAMIC COLORS

                        const iconColor = getValidColor(

                            item.icon_color,

                            "#ffffff"

                        );


                        const backgroundColor = getValidColor(

                            item.background_color,

                            "#68188b"

                        );


                        return (

                            <div
                                className="service-benefit-item"
                                key={item.id}
                            >

                                <div
                                    className="benefit-icon"
                                    style={{
                                        backgroundColor:
                                            backgroundColor,

                                        color: iconColor,
                                    }}
                                >

                                    <Icon
                                        size={28}
                                        strokeWidth={1.7}
                                        color={iconColor}
                                    />

                                </div>


                                <div className="benefit-content">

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

            </div>

        </section>

    );

}
