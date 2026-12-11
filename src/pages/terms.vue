<template>
  <LegalDocument
    accent="Conditions"
    back-link="/"
    :contact="contact"
    eyebrow="Legal"
    intro="These terms cover your use of Resume PH Careers — the free resume and CV builder. By using the builder you agree to them, so please read through. Plain language, no fine print traps."
    :sections="sections"
    show-toc
    title="Terms &amp;"
  />
</template>

<script>
  import LegalDocument from '@/components/legal/LegalDocument.vue'
  import { APP_LINKS } from '@/config/appLinks.js'

  const supportEmail = (APP_LINKS.supportEmail || '').trim()
  const validSupportEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(supportEmail)
    ? supportEmail
    : ''
  const supportLink = validSupportEmail
    ? {
        label: `Email ${validSupportEmail}`,
        href: `mailto:${validSupportEmail}`,
      }
    : null

  export default {
    name: 'TermsPage',
    components: {
      LegalDocument,
    },

    data () {
      return {
        contact: validSupportEmail
          ? {
              text: 'Questions about these terms?',
              hrefLabel: 'Contact support',
              href: `mailto:${validSupportEmail}`,
            }
          : null,
        sections: [
          {
            id: 'terms-of-service',
            title: 'I. Terms of Service',
            items: [
              {
                text: `These terms of service ("Terms") cover your use of and access to Resume PH Careers (the "Service"), the resume and CV building tool operated by Resume PH Careers ("we", "us", or "our"). By using the Service, you agree to be bound by these Terms as well as our Disclaimer, Privacy Policy, and Cookie Policy.`,
              },
              {
                text: `Resume PH Careers is made available for use by individuals of legal age who are preparing a resume or curriculum vitae, and by anyone helping them. If you use the Service on behalf of an organization, you agree to these Terms on that organization's behalf.`,
              },
              {
                text: `Upon your agreement to these Terms, Resume PH Careers grants you a non-exclusive, non-transferable, limited license to use the Service in strict accordance with these Terms. You agree not to use the Service for any fraudulent or unlawful activity. You acknowledge and agree that all content, designs, and features of the Service are the property of Resume PH Careers and are protected by copyright, trademark, and other proprietary rights and laws in the Philippines. All rights not expressly granted here are reserved by Resume PH Careers.`,
              },
              {
                text: `Resume PH Careers is free to use. It requires no account, no sign-up, and no payment. We may add or change features, or offer optional paid features in the future; if we do, we will make the change clear to you before you use them.`,
              },
              {
                text: `Resume PH Careers does not guarantee that the Service, or any content, will always be available or uninterrupted. We may update, change, or discontinue all or any part of the Service with or without notice. We will not be liable to you if the Service is unavailable at any time or for any period.`,
              },
              {
                text: `The Service is a document-building tool. It is not an employment agency, recruitment agency, or career-placement service. Resume PH Careers does not review, verify, or endorse your resume, does not apply for jobs on your behalf, and has no involvement in any hiring decision.`,
              },
              {
                text: `You are responsible for every word you put into your resume. Employers rely on the accuracy of your work experience, job titles, qualifications, and dates of employment. You agree that the information you enter is true, accurate, complete, and your own, and that you will not use this tool to create a false, forged, or misleading document or to misrepresent your qualifications, licenses, credentials, or work experience.`,
              },
              {
                text: `You retain ownership of the resume you create. Resume PH Careers does not claim ownership of any document you create with the Service, and because that document is generated and stored on your own device, we never hold a copy of it.`,
              },
              {
                text: `Resume PH Careers reserves the right, in its sole discretion, to restrict, suspend, or refuse access to the Service at any time and without prior notice if you are not complying with these Terms, or if you are using the Service in a manner that would expose us to danger or liability, disrupt the Service, disrupt other users, or violate Philippine law.`,
              },
              {
                text: `We may revise these Terms from time to time. The most current version will always be posted on this page. By continuing to use or access the Service after revisions come into effect, you agree to be bound by the revised Terms. If any provision of these Terms is held invalid, the remaining provisions will remain in full force.`,
              },
              {
                text: `These Terms are governed by and construed in accordance with the laws of the Philippines, and constitute the whole agreement between Resume PH Careers and you on this subject.`,
              },
            ],
          },
          {
            id: 'disclaimer',
            title: 'II. Disclaimer',
            items: [
              {
                text: `The Service is provided "as is" and "as available", without warranties of any kind, whether express or implied, including without limitation any implied warranty of merchantability or fitness for a particular purpose. To the fullest extent permitted by law, Resume PH Careers disclaims all such warranties.`,
              },
              {
                text: `Resume PH Careers generates resume documents from the information you supply. We do not warrant that the resulting document is accurate, complete, correctly formatted, or suitable for any particular employer, recruitment organization, applicable jurisdiction, or job opening. It is your responsibility to review the finished resume before sending it anywhere.`,
              },
              {
                text: `We do not warrant that the Service will be uninterrupted, timely, secure, or error-free, that defects will be corrected, or that the Service or the servers that make it available are free of viruses or other harmful components.`,
              },
              {
                text: `Resume PH Careers is neither a recruitment agency nor a substitute for an employer or recruitment organization. Resume PH Careers does not engage in recruitment operations and does not participate in any hiring process or deployment activity.`,
              },
              {
                text: `To the fullest extent permitted by law, in no event will Resume PH Careers, its owners, and affiliates be liable for any indirect, special, incidental, punitive, exemplary, or consequential damages, or any loss of use, data, business, profit, goodwill, or reputation. This includes the loss of an unsaved resume draft — which is why we recommend downloading a PDF copy of your resume.`,
              },
              {
                text: `To the fullest extent permitted by law, Resume PH Careers's total liability for any claim arising out of or relating to your use of the Service will not exceed the amount you paid to use the Service, which for the free resume builder is zero.`,
              },
              {
                text: `You release and indemnify Resume PH Careers, its owners, and affiliates, and hold them free and harmless from any and all losses, damages, expenses, rights, claims, and actions of any kind arising out of or relating to your use of the Service, including any resume you create or send to a third party.`,
              },
              {
                text: `The Service may contain links to third-party websites (for example, government agencies, news sites, or employer pages). Those links are provided for your convenience. Resume PH Careers does not sponsor and is not associated with any third-party website and is not responsible for their content or privacy practices.`,
              },
              {
                text: `All company names, logos, and registered trademarks appearing on this website are the property of their respective owners and are used for identification purposes only. Their use does not imply endorsement.`,
              },
            ],
          },
          {
            id: 'your-content',
            title: 'III. Your Content & Responsibilities',
            items: [
              {
                text: `Everything you type into the builder is stored on your own device. This means you — not Resume PH Careers — control your data. You are responsible for keeping a copy of your resume if you want one.`,
              },
              {
                text: `You are responsible for what happens to your resume after you download it. Once you send the PDF to an employer, recruitment organization, or any other party, their privacy practices apply to it. We encourage you to review their privacy policies so you understand how they collect, use, and share your information.`,
              },
              {
                text: `If you use a shared, borrowed, or public computer, remember that your draft may remain in that browser's storage. Use a private/incognito window and click "Clear" when you are done.`,
              },
              {
                text: `You agree not to enter into the Service any content that is unlawful, defamatory, abusive, obscene, discriminatory, or that infringes the rights of another person.`,
              },
              {
                text: `You are solely responsible for complying with any employer or applicable jurisdiction requirement regarding the form, format, and content of your resume or CV.`,
              },
            ],
          },
          {
            id: 'acceptable-use',
            title: 'IV. Acceptable Use',
            items: [
              {
                text: `You may use Resume PH Careers to prepare resumes and CVs for yourself and for others who ask for your help. You may not do any of the following:`,
                subitems: [
                  'Use the Service to create false, forged, or misleading documents, or to misrepresent your identity, qualifications, licenses, credentials, or work experience.',
                  'Hack, "scrape", or "crawl" the Service, whether directly or through intermediaries such as spiders, robots, crawlers, scrapers, framing, iframes, or RSS feeds, or otherwise access or attempt to access information we have not intentionally made available to you.',
                  'Copy, resell, sublicense, or redistribute the Service or its underlying code, or use automated systems to extract data from it.',
                  'Use, or reverse engineer, the underlying APIs of the Service in any manner.',
                  'Upload corrupted files, files that contain viruses, or any other files that may damage the operation of another computer or of the Service.',
                  'Interfere with, overload, or attempt to disrupt the Service or anyone else\'s use of it.',
                  'Violate any applicable law or regulation, including anti-fraud laws and the Data Privacy Act of 2012.',
                  'Use the Service in any manner that violates Philippine law.',
                ],
              },
              {
                text: `You may not use any part of the Service to augment, improve, or build another product or service. All information, content, designs, branding, methods, and features of the Service are the intellectual property of Resume PH Careers, and it is prohibited to collect, save, copy, reshare, publish, or reuse any of this intellectual property, in original or in modified form.`,
              },
              {
                text: `We may suspend or terminate your access to the Service, and remove any abuse, if we find you are violating these rules.`,
              },
            ],
          },
          {
            id: 'privacy-and-cookies',
            title: 'V. Privacy & Cookies',
            items: [
              {
                text: `Resume PH Careers is built around data minimisation. There is no account, and the resume you build is stored only on your own device. It is never uploaded to or saved on a server. The only thing that can ever leave your device is the anonymous, non-personal industry trend count described in our Privacy Policy — and only if you choose to turn it on.`,
              },
              {
                text: `We do not sell, rent, trade, or share your personal information with any third party. Our Privacy Policy sets out the full details, including the anonymous industry trend count — which is off by default and entirely your choice.`,
              },
              {
                text: `We do not use advertising or tracking cookies. The only browser storage we rely on is the local storage that keeps your resume draft and your credit setting on your device. See the Cookie and Browser Storage Policy section of our Privacy Policy for more.`,
              },
            ],
          },
          {
            id: 'contact-us',
            title: 'VI. Contact Us',
            items: [
              {
                text: `We may amend or update these terms from time to time. The most current version will always be posted on this page.`,
              },
              {
                text: `If you have any questions about these Terms and Conditions, or about Resume PH Careers, please feel free to contact us.`,
                link: supportLink,
              },
            ],
          },
        ],
      }
    },
  }
</script>
