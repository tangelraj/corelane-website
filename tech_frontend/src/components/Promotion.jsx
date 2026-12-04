
import { useState, useEffect } from "react";

import { ArrowRight } from "lucide-react";

import useApi from "../hooks/useApi";

import { getImageUrl } from "../services/api";

import "../styles/promotion.css";


// ==========================================
// DEFAULT BACKGROUND IMAGE
// ==========================================

const defaultBackground =
    "/images/promotion-banner.png";


// ==========================================
// VALIDATE BUTTON LINK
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
// PROMOTION COMPONENT
// ==========================================

export default function Promotion() {


    // ======================================
    // FETCH PROMOTION API
    // ======================================

    const {

        data,

        loading,

        error,

    } = useApi("promotion.php");


    // ======================================
    // SECTION DATA
    // ======================================

    const section = data?.section ?? null;


    // ======================================
    // DYNAMIC BACKGROUND IMAGE
    // ======================================

    const backgroundUrl = getImageUrl(

        section?.background_image,

        defaultBackground

    );


    const [backgroundImage, setBackgroundImage] =
        useState("");


    useEffect(() => {

        if (!section) {

            return;

        }

        let cancelled = false;

        const image = new Image();


        image.onload = () => {

            if (!cancelled) {

                setBackgroundImage(backgroundUrl);

            }

        };


        image.onerror = () => {

            if (cancelled) {

                return;

            }

            if (backgroundUrl !== defaultBackground) {

                const fallbackImage = new Image();

                fallbackImage.onload = () => {

                    if (!cancelled) {

                        setBackgroundImage(
                            defaultBackground
                        );

                    }

                };

                fallbackImage.onerror = () => {

                    if (!cancelled) {

                        setBackgroundImage("");

                    }

                };

                fallbackImage.src = defaultBackground;

            } else {

                setBackgroundImage("");

            }

        };


        image.src = backgroundUrl;


        return () => {

            cancelled = true;

            image.onload = null;

            image.onerror = null;

        };

    }, [backgroundUrl, section]);


    // ======================================
    // API ERROR HANDLING
    // ======================================

    useEffect(() => {

        if (error) {

            console.error("Promotion API:", error);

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
    // PRESERVE ORIGINAL HEADING STYLE
    // ======================================

    const rawHighlight = String(

        section.highlighted_title || ""

    ).trim();


    const highlightedTitle =

        rawHighlight.replace(/\.+$/, "");


    // ======================================
    // BUTTON LINK
    // ======================================

    const buttonLink = safeLink(

        section.button_link

    );


    const showButton = Boolean(

        section.button_text && buttonLink

    );


    // ======================================
    // PROMOTION DESIGN
    // ======================================

    return (

        <section

            className="promotion-section"

            id="promotion"

        >

            <div

                className="promotion-container"

                style={

                    backgroundImage

                        ? {

                            backgroundImage:
                                `url(${JSON.stringify(backgroundImage)})`,

                        }

                        : {

                            backgroundImage: "none",

                        }

                }

            >


                {/* BACKGROUND OVERLAY */}

                <div

                    className="promotion-overlay"

                    aria-hidden="true"

                />


                {/* LEFT SIDE CONTENT */}

                <div className="promotion-content">


                    {/* DYNAMIC BADGE */}

                    {section.badge_text && (

                        <span className="promotion-badge">

                            {section.badge_text}

                        </span>

                    )}


                    {/* DYNAMIC HEADING */}

                    <h2 className="promotion-title">

                        {section.title}


                        {highlightedTitle && (

                            <>

                                {" "}

                                <em>

                                    {highlightedTitle}

                                </em>


                                <span className="promotion-dot">

                                    .

                                </span>

                            </>

                        )}

                    </h2>


                    {/* DYNAMIC DESCRIPTION */}

                    {section.description && (

                        <p className="promotion-description">

                            {section.description}

                        </p>

                    )}


                    {/* BUTTON AND ADDITIONAL TEXT */}

                    {(showButton ||
                      section.additional_text) && (

                        <div className="promotion-actions">


                            {/* DYNAMIC BUTTON */}

                            {showButton && (

                                <a

                                    href={buttonLink}

                                    className="promotion-button"

                                >

                                    {section.button_text}

                                    <ArrowRight

                                        size={18}

                                        strokeWidth={1.8}

                                    />

                                </a>

                            )}


                            {/* DYNAMIC ADDITIONAL TEXT */}

                            {section.additional_text && (

                                <span
                                    className="promotion-extra-text"
                                >

                                    {section.additional_text}

                                </span>

                            )}

                        </div>

                    )}

                </div>

            </div>

        </section>

    );

}
