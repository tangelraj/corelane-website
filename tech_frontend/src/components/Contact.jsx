
import { useState, useEffect, useRef } from "react";

import {
    Phone,
    Mail,
    MapPin,
    Clock,
    ArrowRight,
    Info,
    CheckCircle,
    AlertCircle,
    LoaderCircle,
    MessageCircle,
} from "lucide-react";

import useApi from "../hooks/useApi";

import {
    getImageUrl,
    postApi,
} from "../services/api";

import "../styles/contact.css";


// ==========================================
// DEFAULT IMAGE
// ==========================================

const defaultImage = "/images/contact-support.png";


// ==========================================
// INITIAL FORM
// ==========================================

const initialForm = {

    name: "",

    email: "",

    phone: "",

    enquiryType: "",

    message: "",

};


// ==========================================
// SAFE PHONE LINK
// ==========================================

function phoneLink(value) {

    const phone = String(value || "").trim();

    if (!/^\+?[0-9 ()-]+$/.test(phone)) {

        return "";

    }

    const digits = phone.replace(/\D/g, "");

    if (
        digits.length < 7 ||
        digits.length > 15 ||
        /^0+$/.test(digits)
    ) {

        return "";

    }

    return `tel:${phone.startsWith("+") ? "+" : ""}${digits}`;

}


// ==========================================
// SAFE EMAIL LINK
// ==========================================

function emailLink(value) {

    const email = String(value || "").trim();

    return /^[^\s@?&#]+@[^\s@?&#]+\.[^\s@?&#]+$/.test(email)

        ? `mailto:${email}`

        : "";

}


// ==========================================
// SAFE MAP LINK
// ==========================================

function mapLink(value) {

    try {

        const url = new URL(value);

        return url.protocol === "https:"

            ? url.href

            : "";

    } catch {

        return "";

    }

}


// ==========================================
// WHATSAPP LINK
// ==========================================

function whatsappLink(value) {

    const number = String(value || "")
        .trim()
        .replace(/^\+/, "");

    if (!/^[1-9][0-9]{6,14}$/.test(number)) {

        return "";

    }

    return `https://wa.me/${number}`;

}


// ==========================================
// CONTACT COMPONENT
// ==========================================

export default function Contact() {


    // ======================================
    // FETCH CONTACT API
    // ======================================

    const {

        data,

        loading,

        error,

    } = useApi("contact.php");


    const section = data?.section ?? null;


    // ======================================
    // FORM STATE
    // ======================================

    const [formData, setFormData] =
        useState(initialForm);


    const [status, setStatus] =
        useState(null);


    const [submitting, setSubmitting] =
        useState(false);


    const submittingRef = useRef(false);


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
    // DYNAMIC ENQUIRY TYPES
    // ======================================

    const enquiryTypes = Array.isArray(
        data?.enquiry_types
    )

        ? data.enquiry_types

        : [];


    // ======================================
    // HANDLE FORM INPUT
    // ======================================

    const handleChange = (event) => {

        const { name, value } = event.target;

        setFormData(previous => ({

            ...previous,

            [name]: value,

        }));

        setStatus(null);

    };


    // ======================================
    // HANDLE FORM SUBMISSION
    // ======================================

    const handleSubmit = async (event) => {

        event.preventDefault();

        if (submittingRef.current) {

            return;

        }

        setStatus(null);


        const name = formData.name.trim();

        const email = formData.email.trim();

        const phone = formData.phone.trim();

        const message = formData.message.trim();


        // Validate name

        if (name.length < 2) {

            setStatus({

                type: "error",

                message: "Please enter your name.",

            });

            return;

        }


        // Validate email

        if (!emailLink(email)) {

            setStatus({

                type: "error",

                message: "Please enter a valid email address.",

            });

            return;

        }


        // Validate phone

        if (!phoneLink(phone)) {

            setStatus({

                type: "error",

                message: "Please enter a valid phone number.",

            });

            return;

        }


        // Validate enquiry type

        if (!enquiryTypes.some(
            item => item.name === formData.enquiryType
        )) {

            setStatus({

                type: "error",

                message: "Please select an enquiry type.",

            });

            return;

        }


        // Validate message

        if (message.length < 5) {

            setStatus({

                type: "error",

                message: "Please enter a message of at least 5 characters.",

            });

            return;

        }


        // ==================================
        // SUBMIT TO PHP BACKEND
        // ==================================

        submittingRef.current = true;

        setSubmitting(true);

        try {

            const response = await postApi(

                "submit_enquiry.php",

                {

                    name,

                    email,

                    phone,

                    enquiry_type:
                        formData.enquiryType,

                    message,

                }

            );


            setStatus({

                type: "success",

                message:

                    response?.message ||

                    section?.success_message ||

                    "Thank you! Your enquiry has been submitted successfully.",

            });


            // Reset form after successful submission

            setFormData({ ...initialForm });

        } catch (error) {

            setStatus({

                type: "error",

                message:

                    error.message ||

                    "Unable to submit your enquiry. Please try again.",

            });

        } finally {

            submittingRef.current = false;

            setSubmitting(false);

        }

    };


    // ======================================
    // API ERROR HANDLING
    // ======================================

    useEffect(() => {

        if (error) {

            console.error("Contact API:", error);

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
    // DYNAMIC CONTACT DETAILS
    // ======================================

    const details = [

        {

            id: 1,

            Icon: Phone,

            color: "orange",

            title: "Call Us",

            value: section.phone,

            link: phoneLink(section.phone),

        },

        {

            id: 2,

            Icon: Mail,

            color: "purple",

            title: "Email Us",

            value: section.email,

            link: emailLink(section.email),

        },

        {

            id: 3,

            Icon: MapPin,

            color: "orange",

            title: "Visit Us",

            value: section.address,

            link: mapLink(section.map_url),

            external: true,

        },

        {

            id: 4,

            Icon: Clock,

            color: "purple",

            title: "Working Hours",

            value: section.working_hours,

            link: "",

        },

        {

            id: 5,

            Icon: MessageCircle,

            color: "whatsapp",

            title: "WhatsApp Us",

            value: whatsappLink(section.whatsapp_number)
                ? section.whatsapp_number
                : "",

            link: whatsappLink(
                section.whatsapp_number
            ),

            external: true,

        },

    ].filter(item => item.value);


    const StatusIcon = status?.type === "success"

        ? CheckCircle

        : status?.type === "error"

            ? AlertCircle

            : Info;


    // ======================================
    // CONTACT DESIGN
    // ======================================

    return (

        <section
            className="contact-section"
            id="contact"
        >

            <div className="contact-container">


                {/* LEFT SIDE CONTENT */}

                <div className="contact-information">


                    {/* DYNAMIC BADGE */}

                    {section.badge_text && (

                        <span className="contact-badge">

                            {section.badge_text}

                        </span>

                    )}


                    {/* DYNAMIC TITLE */}

                    <h2 className="contact-title">

                        {section.title}

                        {section.highlighted_title && (

                            <>

                                {" "}

                                <em>

                                    {section.highlighted_title}

                                </em>

                            </>

                        )}

                    </h2>


                    {/* DYNAMIC DESCRIPTION */}

                    {section.description && (

                        <p className="contact-description">

                            {section.description}

                        </p>

                    )}


                    {/* CONTACT DETAILS */}

                    <div className="contact-details">

                        {details.map(item => {

                            const Icon = item.Icon;

                            return (

                                <div

                                    key={item.id}

                                    className={
                                        `contact-detail ${item.color}`
                                    }

                                >

                                    <div
                                        className="contact-detail-icon"
                                    >

                                        <Icon

                                            size={23}

                                            strokeWidth={1.8}

                                        />

                                    </div>


                                    <div
                                        className="contact-detail-content"
                                    >

                                        <h3>

                                            {item.title}

                                        </h3>


                                        {item.link ? (

                                            <a

                                                href={item.link}

                                                target={
                                                    item.external
                                                        ? "_blank"
                                                        : undefined
                                                }

                                                rel={
                                                    item.external
                                                        ? "noopener noreferrer"
                                                        : undefined
                                                }

                                            >

                                                {item.value}

                                            </a>

                                        ) : (

                                            <p>

                                                {item.value}

                                            </p>

                                        )}

                                    </div>

                                </div>

                            );

                        })}

                    </div>


                    {/* CUSTOMER SUPPORT IMAGE */}

                    <div className="contact-image-wrapper">

                        {!imageError ? (

                            <img

                                src={currentImage}

                                alt="Customer service and support"

                                className="contact-support-image"

                                loading="lazy"

                                onError={handleImageError}

                            />

                        ) : (

                            <div
                                className="contact-image-placeholder"
                            >

                                <MessageCircle

                                    size={65}

                                    strokeWidth={1.3}

                                />

                            </div>

                        )}

                    </div>

                </div>


                {/* RIGHT SIDE ENQUIRY FORM */}

                <div className="contact-form-card">


                    <div className="contact-form-heading">

                        <h3>

                            {section.form_title}

                        </h3>

                        <p>

                            {section.form_description}

                        </p>

                    </div>


                    <form

                        className="contact-form"

                        onSubmit={handleSubmit}

                        aria-busy={submitting}

                    >


                        {/* NAME */}

                        <div className="contact-form-group">

                            <label htmlFor="contact-name">

                                Your Name <span>*</span>

                            </label>

                            <input

                                id="contact-name"

                                type="text"

                                name="name"

                                placeholder="Enter your name"

                                value={formData.name}

                                onChange={handleChange}

                                autoComplete="name"

                                minLength={2}

                                maxLength={100}

                                disabled={submitting}

                                required

                            />

                        </div>


                        {/* EMAIL AND PHONE */}

                        <div className="contact-form-row">


                            <div className="contact-form-group">

                                <label htmlFor="contact-email">

                                    Email Address <span>*</span>

                                </label>

                                <input

                                    id="contact-email"

                                    type="email"

                                    name="email"

                                    placeholder="Enter your email"

                                    value={formData.email}

                                    onChange={handleChange}

                                    autoComplete="email"

                                    maxLength={150}

                                    disabled={submitting}

                                    required

                                />

                            </div>


                            <div className="contact-form-group">

                                <label htmlFor="contact-phone">

                                    Phone Number <span>*</span>

                                </label>

                                <input

                                    id="contact-phone"

                                    type="tel"

                                    name="phone"

                                    placeholder="Enter phone number"

                                    value={formData.phone}

                                    onChange={handleChange}

                                    autoComplete="tel"

                                    maxLength={20}

                                    disabled={submitting}

                                    required

                                />

                            </div>

                        </div>


                        {/* DYNAMIC ENQUIRY TYPE */}

                        <div className="contact-form-group">

                            <label htmlFor="contact-enquiry">

                                Interested In <span>*</span>

                            </label>


                            <select

                                id="contact-enquiry"

                                name="enquiryType"

                                value={formData.enquiryType}

                                onChange={handleChange}

                                disabled={
                                    submitting ||
                                    enquiryTypes.length === 0
                                }

                                required

                            >

                                <option value="">

                                    Select an option

                                </option>


                                {enquiryTypes.map(item => (

                                    <option

                                        key={item.id}

                                        value={item.name}

                                    >

                                        {item.name}

                                    </option>

                                ))}

                            </select>

                        </div>


                        {/* MESSAGE */}

                        <div className="contact-form-group">

                            <label htmlFor="contact-message">

                                Your Message <span>*</span>

                            </label>

                            <textarea

                                id="contact-message"

                                name="message"

                                placeholder="Tell us how we can help..."

                                value={formData.message}

                                onChange={handleChange}

                                rows={5}

                                minLength={5}

                                maxLength={2000}

                                disabled={submitting}

                                required

                            />

                        </div>


                        {/* NO ENQUIRY TYPES */}

                        {enquiryTypes.length === 0 && (

                            <div className="contact-status error">

                                <Info size={20} />

                                <p>

                                    Enquiry submission is currently unavailable.

                                </p>

                            </div>

                        )}


                        {/* FORM STATUS */}

                        {status && (

                            <div

                                className={
                                    `contact-status ${status.type}`
                                }

                                role={
                                    status.type === "error"
                                        ? "alert"
                                        : "status"
                                }

                            >

                                <StatusIcon size={20} />

                                <p>

                                    {status.message}

                                </p>

                            </div>

                        )}


                        {/* SUBMIT BUTTON */}

                        <button

                            type="submit"

                            className="contact-submit-button"

                            disabled={

                                submitting ||

                                enquiryTypes.length === 0

                            }

                        >

                            {submitting ? (

                                <>

                                    Sending Enquiry...

                                    <LoaderCircle

                                        size={18}

                                        className="contact-spinner"

                                    />

                                </>

                            ) : (

                                <>

                                    {section.button_text ||
                                        "Send Enquiry"}

                                    <ArrowRight

                                        size={18}

                                        strokeWidth={1.8}

                                    />

                                </>

                            )}

                        </button>

                    </form>

                </div>

            </div>

        </section>

    );

}
