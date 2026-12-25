# YSE Tacklebox

## Introduction

Small changes to other modules, for sites with YSE profiles.

- **Forms for profiles and users:** shows the form mode that fits, on the normal
  edit page.
- **Roles:** updates a user's roles when the primary type of their profile
  changes.
- **"Add another item" buttons:** adds the label of the field, for example "Add
  another Award item".
- **Facet blocks:** loads the blocks of the Facets module together with the
  page, not afterwards with BigPipe.


## Requirements

- Drupal 11.5 or later
- PHP 8.3 or later
- [CAS](https://www.drupal.org/project/cas) 3, to find the user of a profile

If the site has the content type `yse_detail_profile`, it needs these fields:

- `field_primary_restype_taxref`: a reference to a taxonomy term, the type
- `field_yse_netid`: the person's NetID

The module does not create them. [Facets](https://www.drupal.org/project/facets)
is optional.


## Installation

Install as you would normally install a contributed Drupal module. For further
information, see
[Installing Drupal Modules](https://www.drupal.org/docs/extending-drupal/installing-drupal-modules).


## Configuration

The module has no settings. Role names and form modes are fixed in the code.

### Form modes

Create the form modes that you need for content and for users at Administration
» Structure » Display modes » Form modes, and enable them on *Manage form
display*. If one does not exist, Drupal shows the default form.

For profiles, the first match applies:

| Situation | Form mode |
|---|---|
| Current user has `administrator` and `profile_manager` | `form_manager` |
| Current user has `administrator` | not changed |
| Current user has `profile_manager` | `form_manager` |
| The profile's type is Postdoc | `form_staff` |
| The profile has another type | `form_` and the type in lower case |
| The profile has no type | not changed |

For user accounts, only the roles of the current user matter. Again, the first
match applies:

| Current user has | Form mode |
|---|---|
| `administrator` | not changed |
| `profile_manager` | `form_manager` |
| `student` | `form_student` |
| `faculty` | `form_faculty` |
| none of these | `form_staff` |

This applies to every form for these profiles and users, including the
registration form, even if the form asks for another form mode.

### Roles

When a saved profile gets another primary type, the module looks for the user
who logs in with CAS with the profile's NetID. It then:

1. removes the `faculty`, `student` and `staff` roles;
2. if the old type was Staff, also removes `profile_manager`, `content_manager`
   and `faculty_support`;
3. adds the role for the new type. Postdocs get `staff`. Types other than
   Faculty, Student, Staff and Postdoc get no role.

Nothing changes between Staff and Postdoc, when a profile is new, or when the
old or new type is empty.

**Take care:**

- The module does not check who changes the type. Anyone who can change the type
  of their own profile can give themselves another role. Leave the field out of
  the forms of people who should not do that.
- Roles change when the profile is saved, even if it is saved as a draft.


## Maintainers

- [slattery](https://github.com/slattery)
